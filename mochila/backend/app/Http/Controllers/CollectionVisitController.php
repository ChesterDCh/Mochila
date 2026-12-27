<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\CollectionVisit;
use Illuminate\Http\Request;

class CollectionVisitController extends Controller
{
    // Recargas o regresos del mismo visitante dentro de esta ventana no suman
    private const DEDUP_MINUTES = 30;

    /**
     * Registrar una visita a la página de una colección (público)
     * POST /api/collections/{slug}/visit
     */
    public function visit(Request $request, Collection $collection)
    {
        if (!$collection->is_active) {
            return response()->json(['message' => 'Colección no encontrada'], 404);
        }

        // La ruta es pública (sin auth:sanctum), pero si llega un token se
        // identifica al usuario para no depender solo de la IP
        $user = auth('sanctum')->user();
        $visitorHash = hash_hmac(
            'sha256',
            $user ? "user:{$user->id}" : 'ip:' . $request->ip() . '|' . $request->userAgent(),
            config('app.key')
        );

        $alreadyCounted = CollectionVisit::where('collection_id', $collection->id)
            ->where('visitor_hash', $visitorHash)
            ->where('visited_at', '>=', now()->subMinutes(self::DEDUP_MINUTES))
            ->exists();

        if (!$alreadyCounted) {
            CollectionVisit::create([
                'collection_id' => $collection->id,
                'user_id' => $user?->id,
                'visitor_hash' => $visitorHash,
                'visited_at' => now(),
            ]);
            $collection->increment('views_count');
        }

        return response()->json([
            'message' => 'Visita registrada exitosamente',
            'data' => [
                'counted' => !$alreadyCounted,
                'views_count' => $collection->views_count,
            ],
        ]);
    }
}
