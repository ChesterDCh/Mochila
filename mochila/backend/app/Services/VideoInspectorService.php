<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Lee metadatos (duración) y extrae thumbnails de archivos de video
 * usando los binarios ffprobe/ffmpeg del sistema.
 */
class VideoInspectorService
{
    /**
     * Duración del video en segundos, o null si ffprobe no pudo leerla
     * (binario ausente, archivo corrupto, etc. — nunca lanza excepción).
     */
    public function getDuration(string $absolutePath): ?int
    {
        $result = Process::timeout(60)->run([
            'ffprobe', '-v', 'error',
            '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1',
            $absolutePath,
        ]);

        if ($result->failed()) {
            Log::warning('ffprobe falló al leer la duración del video', [
                'path' => $absolutePath,
                'error' => trim($result->errorOutput()),
            ]);

            return null;
        }

        $seconds = (float) trim($result->output());

        return $seconds > 0 ? (int) round($seconds) : null;
    }

    /**
     * Extrae un frame del video como thumbnail JPEG y lo guarda en el disco
     * "public" dentro de $directory. Devuelve la ruta relativa (para
     * Storage::disk('public')->url()) o null si la extracción falló.
     */
    public function extractThumbnail(string $absolutePath, string $directory, ?int $durationSeconds = null): ?string
    {
        // Busca un frame a ~10% del video (evita fundidos a negro iniciales),
        // acotado entre 1 y 10 segundos; si no hay duración, toma el segundo 1.
        $seekSeconds = $durationSeconds && $durationSeconds > 2
            ? max(1, min(10, (int) ($durationSeconds * 0.1)))
            : 1;

        $relativePath = trim($directory, '/') . '/' . Str::uuid() . '.jpg';
        $outputAbsolutePath = Storage::disk('public')->path($relativePath);

        if (!is_dir(dirname($outputAbsolutePath))) {
            mkdir(dirname($outputAbsolutePath), 0755, true);
        }

        $result = Process::timeout(60)->run([
            'ffmpeg', '-y',
            '-ss', (string) $seekSeconds,
            '-i', $absolutePath,
            '-frames:v', '1',
            '-q:v', '2',
            $outputAbsolutePath,
        ]);

        if ($result->failed() || !is_file($outputAbsolutePath)) {
            Log::warning('ffmpeg falló al generar el thumbnail del video', [
                'path' => $absolutePath,
                'error' => trim($result->errorOutput()),
            ]);

            return null;
        }

        return $relativePath;
    }
}
