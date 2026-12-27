<?php

namespace App\Console\Commands;

use App\Models\RadioTrack;
use App\Services\RadioService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Importación masiva a la radio desde la carpeta radio/import/ (útil para
 * cargar muchas pistas sin pasar por el panel) y registro de los .ogg que
 * ya estén en radio/music/ sin fila en la base de datos.
 */
class RadioImport extends Command
{
    protected $signature = 'radio:import {--delete : Borrar los originales de import/ tras importarlos}';

    protected $description = 'Importa a la radio los audios de radio/import/ y los .ogg sueltos de radio/music/';

    public function handle(RadioService $radio): int
    {
        $disk = Storage::disk('radio');
        $known = RadioTrack::pluck('filename')->all();

        // .ogg en music/ sin registrar (p. ej. convertidos a mano)
        $adopted = [];
        foreach ($disk->files('music') as $path) {
            $file = basename($path);
            if (! str_ends_with(strtolower($file), '.ogg') || in_array($file, $known, true)) {
                continue;
            }
            $radio->adopt($file);
            $adopted[] = pathinfo($file, PATHINFO_FILENAME);
            $this->line("  registrada  {$file}");
        }

        // Audios de import/: se saltan los ya importados (mismo nombre base)
        $importedNames = RadioTrack::pluck('original_name')
            ->map(fn ($name) => pathinfo((string) $name, PATHINFO_FILENAME))
            ->all();
        $extensions = config('radio.extensions');
        $imported = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($disk->allFiles('import') as $path) {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (! in_array($extension, $extensions, true)) {
                continue;
            }

            $name = basename($path);
            if (in_array(pathinfo($name, PATHINFO_FILENAME), $importedNames, true)) {
                $skipped++;

                continue;
            }

            $this->line("  convirtiendo {$name}");
            try {
                $radio->import($disk->path($path), $name);
                $imported++;
                if ($this->option('delete')) {
                    $disk->delete($path);
                }
            } catch (RuntimeException $e) {
                $failed++;
                $this->error('  '.$e->getMessage());
            }
        }

        $radio->sync();

        $this->info(sprintf(
            'Importadas: %d · registradas desde music/: %d · ya existentes: %d · con error: %d',
            $imported, count($adopted), $skipped, $failed,
        ));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
