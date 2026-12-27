<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Aviso por correo si el disco del contenido alcanza LIMIT_DISK
Schedule::command('disk:check')->hourly()->withoutOverlapping();

// Oyentes de la radio, minuto a minuto, para el histórico del dashboard
Schedule::command('radio:sample')->everyMinute()->withoutOverlapping();
