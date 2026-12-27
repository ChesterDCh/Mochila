<?php

namespace App\Http\Controllers;

use App\Services\ProofOfWorkService;
use Illuminate\Http\Request;

class DownloadChallengeController extends Controller
{
    /**
     * Desafío anti-robot que el front resuelve antes de pedir un enlace de descarga.
     * GET /api/downloads/challenge
     */
    public function challenge(Request $request, ProofOfWorkService $pow)
    {
        return response()->json([
            'message' => 'Desafío generado',
            'data' => $pow->createChallenge($request->user()->id),
        ]);
    }

    /**
     * Valores por defecto que usa el panel al subir compactados.
     * GET /api/downloads/config
     */
    public function config()
    {
        return response()->json([
            'message' => 'Configuración de descargas',
            'data' => [
                'default_archive_password' => config('downloads.default_archive_password'),
            ],
        ]);
    }
}
