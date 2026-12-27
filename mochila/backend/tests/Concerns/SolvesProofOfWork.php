<?php

namespace Tests\Concerns;

use App\Services\ProofOfWorkService;

/** Resuelve por fuerza bruta el desafío anti-robot de las descargas (en tests max_number es bajo). */
trait SolvesProofOfWork
{
    protected function powHeader(int $userId): array
    {
        $challenge = app(ProofOfWorkService::class)->createChallenge($userId);

        for ($number = 0; $number <= $challenge['maxnumber']; $number++) {
            if (hash('sha256', $challenge['salt'].$number) === $challenge['challenge']) {
                break;
            }
        }

        return ['X-Pow-Solution' => base64_encode(json_encode([...$challenge, 'number' => $number]))];
    }
}
