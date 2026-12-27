<?php

namespace App\Console\Commands;

use App\Jobs\TranscodeToHls;
use App\Models\MediaFile;
use Illuminate\Console\Command;

/**
 * Encola la conversión a HLS de videos ya subidos (anteriores a la calidad
 * adaptativa, o cuya conversión falló).
 */
class TranscodeHls extends Command
{
    protected $signature = 'media:transcode-hls
        {--id=* : IDs de media_files concretos}
        {--all : Todos los videos sin HLS completado (incluye los fallidos)}
        {--force : Reconvertir aunque ya tengan HLS}';

    protected $description = 'Encola la conversión a HLS multi-calidad de los videos subidos';

    public function handle(): int
    {
        $ids = $this->option('id');
        if (! $ids && ! $this->option('all')) {
            $this->error('Indica --id=N (repetible) o --all.');

            return self::FAILURE;
        }

        $query = MediaFile::query()
            ->whereNull('song_id')
            ->whereNotNull('file_path')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->when(! $this->option('force'), fn ($q) => $q->where(
                fn ($q) => $q->whereNull('hls_status')->orWhere('hls_status', '!=', 'completed')
            ));

        $count = 0;
        foreach ($query->lazyById() as $mediaFile) {
            $mediaFile->update(['hls_status' => 'pending']);
            TranscodeToHls::dispatch($mediaFile);
            $this->line("  encolado  #{$mediaFile->id}  {$mediaFile->file_path}");
            $count++;
        }

        $this->info("{$count} video(s) encolado(s). El worker de la cola (servicio queue) los irá convirtiendo.");

        return self::SUCCESS;
    }
}
