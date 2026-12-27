<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Imágenes del disco público: en la BD se guarda la ruta relativa al disco
 * (posters/x.jpg) y la URL se arma al leer con APP_URL, así el host no queda
 * escrito en los datos. Las URLs externas (avatar de Google, pósters por URL)
 * se guardan y devuelven tal cual.
 */
class StorageUrl implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::toUrl($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::toPath($value);
    }

    /** URL pública de una ruta del disco; las URLs externas pasan sin cambios. */
    public static function toUrl(?string $value): ?string
    {
        if (! $value || self::isUrl($value)) {
            return $value ?: null;
        }

        return Storage::disk('public')->url($value);
    }

    /** Una URL del propio disco público se reduce a su ruta relativa. */
    public static function toPath(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        $base = Storage::disk('public')->url('');

        return str_starts_with($value, $base) ? substr($value, strlen($base)) : $value;
    }

    /** Ya es una URL (externa, o relativa a la raíz como las del disco falso de los tests). */
    private static function isUrl(string $value): bool
    {
        return str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, '/');
    }
}
