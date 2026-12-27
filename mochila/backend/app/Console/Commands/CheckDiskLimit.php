<?php

namespace App\Console\Commands;

use App\Services\DiskSpaceService;
use Illuminate\Console\Command;

/**
 * Revisión periódica del disco: también crece sin subidas (conversión a HLS,
 * miniaturas, logs), así que el aviso no depende solo de que alguien suba algo.
 */
class CheckDiskLimit extends Command
{
    protected $signature = 'disk:check';

    protected $description = 'Comprueba la ocupación del disco frente a LIMIT_DISK y avisa a administradores y moderadores';

    public function handle(DiskSpaceService $diskSpace): int
    {
        $limit = $diskSpace->limitPercent();

        foreach ($diskSpace->usage() as $disk) {
            $this->line(sprintf('%s: %.2f%% ocupado (límite %d%%)', $disk['path'], $disk['percent'], $limit));
        }

        $disk = $diskSpace->diskOverLimit();

        if (! $disk) {
            $this->info('Hay espacio suficiente.');

            return self::SUCCESS;
        }

        $this->error('Se alcanzó el límite de capacidad del disco.');
        $this->line($diskSpace->notifyStaff($disk)
            ? 'Aviso enviado a administradores y moderadores.'
            : 'Aviso ya enviado recientemente (o sin destinatarios); no se repite.');

        return self::FAILURE;
    }
}
