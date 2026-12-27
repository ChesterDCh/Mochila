<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Límite de ocupación del disco (NAS)
    |--------------------------------------------------------------------------
    |
    | Al llegar a ~95% el NAS empieza a dar problemas, así que las subidas se
    | rechazan cuando el disco alcanzaría este porcentaje de ocupación y se
    | avisa por correo a administradores y moderadores.
    |
    */

    // Porcentaje máximo de ocupación (LIMIT_DISK=90 → 90%)
    'percent' => (int) env('LIMIT_DISK', 90),

    // Carpetas a vigilar (separadas por coma). Por defecto, donde se guardan
    // los videos/subtítulos (disco "public") y las pistas de la radio.
    'paths' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'LIMIT_DISK_PATHS',
        storage_path('app/public').','.env('RADIO_PATH', storage_path('app/radio'))
    ))))),

    // Tiempo mínimo entre correos de aviso, para no saturar los buzones
    'notify_every_minutes' => (int) env('LIMIT_DISK_NOTIFY_EVERY', 360),

];
