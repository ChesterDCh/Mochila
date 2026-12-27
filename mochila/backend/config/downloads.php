<?php

return [
    // Contraseña que se propone al subir un compactado si el admin no indica otra
    'default_archive_password' => env('DEFAULT_ARCHIVE_PASSWORD', 'mochila'),

    // Prueba de trabajo anti-robot (ver App\Services\ProofOfWorkService):
    // el navegador prueba hasta max_number hashes SHA-256; 100000 tarda ~1 s en un móvil.
    'pow' => [
        'max_number' => (int) env('DOWNLOAD_POW_MAX_NUMBER', 100000),
        'ttl_seconds' => (int) env('DOWNLOAD_POW_TTL', 300),
    ],

    // Límites de enlaces de descarga generados
    'limits' => [
        'per_minute' => (int) env('DOWNLOAD_LIMIT_PER_MINUTE', 10),
        'per_day' => (int) env('DOWNLOAD_LIMIT_PER_DAY', 100),
        'per_ip_minute' => (int) env('DOWNLOAD_LIMIT_PER_IP_MINUTE', 20),
    ],

    // Duración de la URL firmada de reproducción de los originales (videos y música)
    'stream_ttl_hours' => (int) env('STREAM_URL_TTL_HOURS', 6),

    // true detrás de nginx (docker): el stream se entrega con X-Accel-Redirect
    // a la location interna /_protected/; false lo sirve PHP (tests, artisan serve)
    'x_accel' => (bool) env('DOWNLOAD_X_ACCEL', true),
];
