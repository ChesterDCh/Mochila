<?php

namespace App\Http\Middleware;

use App\Services\DiskSpaceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rechaza cualquier subida de archivos si el disco (NAS) alcanzaría el límite
 * LIMIT_DISK, y avisa a administradores y moderadores. Va en el grupo api para
 * cubrir todas las subidas (videos, subtítulos, radio, avatares) sin tocar
 * cada ruta; las peticiones sin archivos no se ven afectadas.
 */
class EnsureDiskCapacity
{
    public function __construct(private readonly DiskSpaceService $diskSpace) {}

    public function handle(Request $request, Closure $next): Response
    {
        $files = Arr::flatten($request->allFiles());

        // Sin sesión la petición acabará en 401 de todas formas; no revelar el
        // estado del disco ni disparar avisos a anónimos
        if (! $files || ! $request->user('sanctum')) {
            return $next($request);
        }

        $incomingBytes = array_sum(array_map(fn (UploadedFile $file) => (int) $file->getSize(), $files));

        if ($disk = $this->diskSpace->diskOverLimit($incomingBytes)) {
            $this->diskSpace->notifyStaff($disk);

            return response()->json([
                'message' => 'No hay espacio suficiente en el disco: se alcanzó el límite del '
                    .$this->diskSpace->limitPercent().'% de capacidad. Se ha avisado a los administradores.',
            ], Response::HTTP_INSUFFICIENT_STORAGE);
        }

        $response = $next($request);

        // La subida pudo dejar el disco justo en el límite: avisar ya y no
        // esperar a que alguien choque con él
        if ($response->isSuccessful() && $disk = $this->diskSpace->diskOverLimit()) {
            $this->diskSpace->notifyStaff($disk);
        }

        return $response;
    }
}
