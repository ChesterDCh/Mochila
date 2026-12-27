<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Prueba de trabajo anti-robot para las descargas (mismo esquema que ALTCHA,
 * sin servicios externos: reCAPTCHA y Cloudflare no cargan desde Cuba).
 *
 * El servidor elige un número secreto n y entrega sha256(salt + n); el
 * navegador tiene que encontrar n probando de 0 a max_number. Cuesta ~1 s a
 * una persona, pero multiplica el costo de un robot que descarga en masa.
 * El salt lleva el usuario y la expiración, y la firma HMAC impide fabricar
 * desafíos fáciles. Cada solución vale para una sola descarga.
 */
class ProofOfWorkService
{
    public function createChallenge(int $userId): array
    {
        $maxNumber = max(1, config('downloads.pow.max_number'));
        $expires = now()->addSeconds(config('downloads.pow.ttl_seconds'))->timestamp;
        $salt = Str::random(16)."?user={$userId}&expires={$expires}";
        $challenge = hash('sha256', $salt.random_int(0, $maxNumber));

        return [
            'algorithm' => 'SHA-256',
            'challenge' => $challenge,
            'salt' => $salt,
            'maxnumber' => $maxNumber,
            'signature' => $this->sign($challenge),
        ];
    }

    /** Acepta la solución en base64 (JSON) o como array: {algorithm, challenge, number, salt, signature}. */
    public function verify(string|array|null $payload, int $userId): bool
    {
        if (is_string($payload)) {
            $payload = json_decode(base64_decode($payload, true) ?: '', true);
        }
        if (! is_array($payload)) {
            return false;
        }

        $challenge = (string) ($payload['challenge'] ?? '');
        $salt = (string) ($payload['salt'] ?? '');
        $number = $payload['number'] ?? null;
        $signature = (string) ($payload['signature'] ?? '');

        if (! is_numeric($number) || ! hash_equals($this->sign($challenge), $signature)) {
            return false;
        }

        parse_str((string) parse_url($salt, PHP_URL_QUERY), $params);
        if ((int) ($params['user'] ?? 0) !== $userId || (int) ($params['expires'] ?? 0) < now()->timestamp) {
            return false;
        }

        if (! hash_equals($challenge, hash('sha256', $salt.(int) $number))) {
            return false;
        }

        // Un solo uso: la misma solución no sirve para una segunda descarga
        return Cache::add('pow:'.hash('sha256', $salt), 1, config('downloads.pow.ttl_seconds'));
    }

    private function sign(string $challenge): string
    {
        return hash_hmac('sha256', $challenge, config('app.key'));
    }
}
