<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las imágenes se guardaban como URL absoluta (Storage::url()), con el host
 * del momento escrito en la BD (localhost, la IP de la LAN…). Ahora se guarda
 * la ruta relativa al disco público y el cast StorageUrl arma la URL al leer.
 * Solo se reducen las URLs de un host local o del propio APP_URL; las
 * externas (avatar de Google, pósters por URL) se quedan como están.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'contents' => ['poster_url', 'backdrop_url'],
        'episodes' => ['thumbnail_url'],
        'seasons' => ['poster_url'],
        'collections' => ['image_url', 'banner_url'],
        'users' => ['avatar_url'],
    ];

    public function up(): void
    {
        $this->rewrite(fn (string $value) => $this->localPath($value));
    }

    public function down(): void
    {
        $base = rtrim(config('app.url'), '/').'/storage/';

        $this->rewrite(fn (string $value) => preg_match('#^https?://#', $value) ? null : $base.$value);
    }

    /** Aplica $map a cada valor no nulo; si devuelve null, la fila no se toca. */
    private function rewrite(callable $map): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                DB::table($table)->whereNotNull($column)->pluck($column, 'id')
                    ->each(function (string $value, int $id) use ($table, $column, $map) {
                        if (($new = $map($value)) !== null && $new !== $value) {
                            DB::table($table)->where('id', $id)->update([$column => $new]);
                        }
                    });
            }
        }
    }

    private function localPath(string $value): ?string
    {
        $host = parse_url($value, PHP_URL_HOST);
        $path = parse_url($value, PHP_URL_PATH);
        if (! $host || ! $path || ! str_starts_with($path, '/storage/')) {
            return null;
        }

        $local = in_array($host, ['localhost', '127.0.0.1', 'nginx', parse_url(config('app.url'), PHP_URL_HOST)], true)
            || preg_match('/^(10|192\.168|172\.(1[6-9]|2\d|3[01]))\./', $host);

        return $local ? substr($path, strlen('/storage/')) : null;
    }
};
