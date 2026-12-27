<?php

namespace App\Console\Commands;

use App\Services\RadioService;
use Illuminate\Console\Command;

class RadioSample extends Command
{
    protected $signature = 'radio:sample';

    protected $description = 'Guarda cuántos oyentes tiene la radio ahora mismo (estadísticas del dashboard)';

    public function handle(RadioService $radio): int
    {
        $sample = $radio->sampleListeners();

        if (! $sample) {
            $this->info('La radio no está emitiendo: no se guarda muestra.');

            return self::SUCCESS;
        }

        $this->info("Oyentes: {$sample->listeners}");

        return self::SUCCESS;
    }
}
