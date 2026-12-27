<?php

namespace App\Services;

use App\Mail\DiskLimitReached;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Controla la ocupación del disco donde se guarda el contenido (NAS) frente
 * al límite LIMIT_DISK, y avisa a administradores y moderadores al alcanzarlo.
 */
class DiskSpaceService
{
    private const NOTIFIED_CACHE_KEY = 'disk-limit:notified';

    public function limitPercent(): int
    {
        return (int) config('disk_limit.percent');
    }

    /**
     * Uso de cada disco vigilado. Varias carpetas del mismo disco se cuentan
     * una sola vez (mismo total/libre).
     *
     * @return array<int, array{path: string, total: int, free: int, used: int, percent: float}>
     */
    public function usage(): array
    {
        $disks = [];

        foreach (config('disk_limit.paths') as $path) {
            $total = is_dir($path) ? @disk_total_space($path) : false;
            $free = is_dir($path) ? @disk_free_space($path) : false;

            if (! $total || $free === false) {
                Log::warning("Límite de disco: no se pudo leer la capacidad de {$path}");

                continue;
            }

            $key = $total.':'.$free;
            $disks[$key] ??= [
                'path' => $path,
                'total' => (int) $total,
                'free' => (int) $free,
                'used' => (int) ($total - $free),
                'percent' => round(($total - $free) * 100 / $total, 2),
            ];
        }

        return array_values($disks);
    }

    /**
     * Disco vigilado que alcanzaría el límite si se escribieran $incomingBytes
     * más en él, o null si hay espacio.
     *
     * @return array{path: string, total: int, free: int, used: int, percent: float}|null
     */
    public function diskOverLimit(int $incomingBytes = 0): ?array
    {
        foreach ($this->usage() as $disk) {
            $projected = ($disk['used'] + $incomingBytes) * 100 / $disk['total'];

            if ($projected >= $this->limitPercent()) {
                return $disk;
            }
        }

        return null;
    }

    /**
     * Envía el aviso a los administradores y moderadores activos, como mucho
     * una vez cada `notify_every_minutes`.
     */
    public function notifyStaff(array $disk): bool
    {
        $minutes = max(1, (int) config('disk_limit.notify_every_minutes'));

        // Cache::add es atómico: solo la primera petición que choque con el
        // límite envía los correos aunque lleguen varias subidas a la vez
        if (! Cache::add(self::NOTIFIED_CACHE_KEY, now()->toIso8601String(), now()->addMinutes($minutes))) {
            return false;
        }

        $recipients = User::role(['administrador', 'moderador'])
            ->where('is_active', true)
            ->get(['id', 'name', 'email']);

        if ($recipients->isEmpty()) {
            Log::error('Límite de disco alcanzado, pero no hay administradores ni moderadores activos a quien avisar', $disk);

            return false;
        }

        foreach ($recipients as $user) {
            Mail::to($user->email)->queue(new DiskLimitReached($user->name, $disk, $this->limitPercent()));
        }

        Log::warning('Límite de disco alcanzado: aviso enviado a '.$recipients->count().' usuarios', $disk);

        return true;
    }
}
