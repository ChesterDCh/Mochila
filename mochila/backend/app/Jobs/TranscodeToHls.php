<?php

namespace App\Jobs;

use App\Mail\HlsConversionFailed;
use App\Models\ConversionJob;
use App\Models\MediaFile;
use App\Models\User;
use App\Services\HlsTranscoderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Genera la versión HLS multi-calidad de un video subido. Mientras tanto el
 * reproductor sigue usando el MP4 original, que no se toca.
 */
class TranscodeToHls implements ShouldQueue
{
    use Queueable;

    /** Una conversión fallida no mejora reintentándola: se relanza con media:transcode-hls. */
    public int $tries = 1;

    public int $timeout = HlsTranscoderService::TIMEOUT_SECONDS + 300;

    /** Si el archivo se borró antes de que el worker lo tome, no hay nada que convertir. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public MediaFile $mediaFile) {}

    public function handle(HlsTranscoderService $transcoder): void
    {
        $mediaFile = $this->mediaFile;
        if (! $mediaFile->file_path || ! Storage::disk('public')->exists($mediaFile->file_path)) {
            $mediaFile->update(['hls_status' => 'failed']);
            $this->notifyStaff($mediaFile, 'El archivo original no está en el disco');

            return;
        }

        $job = ConversionJob::create([
            'media_file_id' => $mediaFile->id,
            'original_path' => $mediaFile->file_path,
            'target_quality' => 'hls',
            'status' => 'processing',
            'started_at' => now(),
        ]);
        $mediaFile->update(['hls_status' => 'processing']);

        $masterPath = $transcoder->transcode(
            Storage::disk('public')->path($mediaFile->file_path),
            $mediaFile->hlsDirectory(),
            fn (int $percent) => $job->update(['progress' => $percent]),
        );

        // El video pudo reemplazarse o borrarse mientras se convertía
        $mediaFile = $mediaFile->fresh();
        if (! $mediaFile) {
            // Se borró el registro: los segmentos recién generados quedarían huérfanos
            if ($masterPath) {
                Storage::disk('public')->deleteDirectory(dirname($masterPath));
            }

            return;
        }
        if ($mediaFile->file_path !== $job->original_path) {
            $job->update(['status' => 'failed', 'error_message' => 'El video cambió durante la conversión', 'completed_at' => now()]);

            return;
        }

        if (! $masterPath) {
            $job->update(['status' => 'failed', 'error_message' => 'ffmpeg no pudo convertir el video (ver laravel.log)', 'completed_at' => now()]);
            $mediaFile->update(['hls_status' => 'failed']);
            $this->notifyStaff($mediaFile, 'ffmpeg no pudo leer o convertir el archivo (detalle en laravel.log)');

            return;
        }

        $job->update(['status' => 'completed', 'progress' => 100, 'completed_at' => now()]);
        $mediaFile->update(['hls_path' => $masterPath, 'hls_status' => 'completed']);
    }

    public function failed(?Throwable $exception): void
    {
        $this->mediaFile->update(['hls_status' => 'failed']);
        ConversionJob::where('media_file_id', $this->mediaFile->id)
            ->where('status', 'processing')
            ->update([
                'status' => 'failed',
                'error_message' => $exception ? mb_substr($exception->getMessage(), 0, 1000) : null,
                'completed_at' => now(),
            ]);
        $this->notifyStaff($this->mediaFile, $exception instanceof MaxAttemptsExceededException
            ? 'La conversión se interrumpió (tiempo máximo superado o worker reiniciado)'
            : 'Error inesperado durante la conversión (detalle en laravel.log)');
    }

    /**
     * Avisa por correo a administradores y moderadores activos: sin HLS, un
     * original que no es MP4/WebM (AVI, MKV…) no se puede ver en el navegador.
     */
    private function notifyStaff(MediaFile $mediaFile, string $reason): void
    {
        $mediaFile->loadMissing(['content', 'episode', 'song']);
        $title = $mediaFile->content?->title ?? $mediaFile->episode?->title ?? $mediaFile->song?->title ?? 'archivo #'.$mediaFile->id;
        $format = $mediaFile->file_format ?: (string) pathinfo((string) $mediaFile->file_path, PATHINFO_EXTENSION);

        // whereHas y no User::role(): este no lanza si los roles aún no existen
        $recipients = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['administrador', 'moderador']))
            ->where('is_active', true)
            ->get(['id', 'name', 'email']);

        foreach ($recipients as $user) {
            try {
                Mail::to($user->email)->send(new HlsConversionFailed($user->name, $title, $format, $reason, $mediaFile->id));
            } catch (Throwable $e) {
                // Sin correo no se pierde nada más: el estado "failed" ya quedó guardado
                Log::warning('No se pudo enviar el aviso de conversión HLS fallida', [
                    'media_file_id' => $mediaFile->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
