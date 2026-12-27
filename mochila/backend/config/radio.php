<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Radio en vivo (Icecast2 + ices2)
    |--------------------------------------------------------------------------
    |
    | Los archivos viven en el disco "radio" (config/filesystems.php). ices2
    | ve la carpeta music/ montada en `ices_music_path`, así que la playlist
    | se escribe con esa ruta y no con la de este contenedor.
    |
    */

    'icecast_url' => env('ICECAST_URL', 'http://icecast:8000'),

    'mount' => env('RADIO_MOUNT', '/radio.ogg'),

    'ices_music_path' => env('RADIO_ICES_MUSIC_PATH', '/music'),

    // Extensiones aceptadas al subir/importar (ffmpeg las convierte a Ogg Vorbis)
    'extensions' => ['mp3', 'ogg', 'oga', 'wav', 'flac', 'm4a', 'aac', 'opus'],

    // Tamaño máximo de subida en KB
    'max_upload_kb' => (int) env('RADIO_MAX_UPLOAD_KB', 512000),

];
