<?php

namespace App\Console\Commands;

use App\Services\RadioService;
use Illuminate\Console\Command;

class RadioSync extends Command
{
    protected $signature = 'radio:sync';

    protected $description = 'Reescribe la playlist y el estado que lee ices2 (radio/control/)';

    public function handle(RadioService $radio): int
    {
        $radio->sync();
        $this->info('Playlist y estado de la radio actualizados.');

        return self::SUCCESS;
    }
}
