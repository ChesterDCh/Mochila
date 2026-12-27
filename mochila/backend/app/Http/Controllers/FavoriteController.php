<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Favorite;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * Mis favoritos
     * GET /api/users/me/favorites
     */
    public function index(Request $request)
    {
        $favorites = Favorite::where('user_id', $request->user()->id)
            ->whereHas('content', fn ($q) => $q->where('is_active', true))
            ->with('content.genre:id,name,slug')
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Favoritos obtenidos exitosamente',
            'data' => $favorites,
        ]);
    }

    /**
     * Marcar / desmarcar un contenido como favorito
     * POST /api/content/{content}/favorite
     */
    public function toggle(Request $request, Content $content)
    {
        $favorite = Favorite::where('user_id', $request->user()->id)
            ->where('content_id', $content->id)
            ->first();

        if ($favorite) {
            $favorite->delete();
        } else {
            Favorite::create(['user_id' => $request->user()->id, 'content_id' => $content->id]);
        }

        return response()->json([
            'message' => $favorite ? 'Eliminado de favoritos' : 'Agregado a favoritos',
            'data' => ['is_favorite' => ! $favorite],
        ]);
    }
}
