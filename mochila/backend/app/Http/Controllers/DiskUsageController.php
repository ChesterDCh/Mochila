<?php

namespace App\Http\Controllers;

use App\Services\DiskSpaceService;

class DiskUsageController extends Controller
{
    /**
     * Ocupación del disco del contenido frente al límite LIMIT_DISK
     * GET /api/disk-usage
     */
    public function index(DiskSpaceService $diskSpace)
    {
        // Sin rutas: el panel solo necesita las cifras
        $disks = array_map(fn (array $disk) => array_diff_key($disk, ['path' => true]), $diskSpace->usage());

        return response()->json([
            'message' => 'Uso de disco obtenido exitosamente',
            'data' => [
                'limit_percent' => $diskSpace->limitPercent(),
                'over_limit' => $diskSpace->diskOverLimit() !== null,
                'disks' => $disks,
            ],
        ]);
    }
}
