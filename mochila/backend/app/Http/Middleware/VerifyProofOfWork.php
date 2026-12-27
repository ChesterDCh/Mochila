<?php

namespace App\Http\Middleware;

use App\Services\ProofOfWorkService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Exige la cabecera X-Pow-Solution resuelta (ver ProofOfWorkService) antes de generar un enlace de descarga. */
class VerifyProofOfWork
{
    public function __construct(private readonly ProofOfWorkService $pow) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $this->pow->verify($request->header('X-Pow-Solution'), $request->user()->id)) {
            return response()->json([
                'message' => 'Verificación anti-robot no válida. Vuelve a intentarlo.',
                'code' => 'pow_required',
            ], 403);
        }

        return $next($request);
    }
}
