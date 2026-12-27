<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Rating;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    /**
     * Crear o actualizar mi valoración de un contenido (escala 1-10)
     * POST /api/content/{content}/ratings
     */
    public function store(Request $request, Content $content)
    {
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:10',
        ]);

        $rating = Rating::updateOrCreate(
            ['user_id' => $request->user()->id, 'content_id' => $content->id],
            ['rating' => $validated['rating']]
        );

        $content->update(['rating' => round($content->ratings()->avg('rating'), 1)]);

        return response()->json([
            'message' => 'Valoración registrada exitosamente',
            'data' => [
                'rating' => $rating,
                'content_rating' => $content->rating,
                'ratings_count' => $content->ratings()->count(),
            ],
        ], 200);
    }

    /**
     * Ver mi valoración de un contenido
     * GET /api/content/{content}/ratings/me
     */
    public function myRating(Request $request, Content $content)
    {
        $rating = Rating::where('user_id', $request->user()->id)
            ->where('content_id', $content->id)
            ->first();

        return response()->json([
            'message' => 'Valoración obtenida exitosamente',
            'data' => $rating,
        ]);
    }

    /**
     * Eliminar mi valoración de un contenido
     * DELETE /api/content/{content}/ratings
     */
    public function destroy(Request $request, Content $content)
    {
        $deleted = Rating::where('user_id', $request->user()->id)
            ->where('content_id', $content->id)
            ->delete();

        if (!$deleted) {
            return response()->json([
                'message' => 'No tienes una valoración registrada para este contenido',
            ], 404);
        }

        $average = $content->ratings()->avg('rating');
        $content->update(['rating' => $average ? round($average, 1) : null]);

        return response()->json([
            'message' => 'Valoración eliminada exitosamente',
            'data' => [
                'content_rating' => $content->rating,
                'ratings_count' => $content->ratings()->count(),
            ],
        ]);
    }
}
