<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\DownloadBasketItem;
use App\Models\Episode;
use App\Models\Season;
use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DownloadBasketController extends Controller
{
    /** Contenidos que se descargan directamente; las series se agregan por temporada o por episodio. */
    private const DOWNLOADABLE_TYPES = ['movie', 'document', 'archive', 'music', 'album'];

    /**
     * Mi cesta de descargas
     * GET /api/users/me/download-basket
     */
    public function index(Request $request)
    {
        $items = DownloadBasketItem::where('user_id', $request->user()->id)
            ->whereHas('content', fn ($q) => $q->where('is_active', true))
            ->with([
                'content:id,title,slug,type,poster_url',
                'song:id,content_id,title,artist,track_number,duration',
                'season:id,series_id,season_number,title',
                'episode:id,season_id,episode_number,title',
                'episode.season:id,season_number',
            ])
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Cesta de descargas obtenida exitosamente',
            'data' => $items,
        ]);
    }

    /**
     * Agregar a la cesta un contenido, una canción, una temporada o un episodio (uno solo de los cuatro)
     * POST /api/users/me/download-basket
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'content_id' => 'required_without_all:song_id,season_id,episode_id|nullable|integer|exists:contents,id',
            'song_id' => 'required_without_all:content_id,season_id,episode_id|nullable|integer|exists:songs,id',
            'season_id' => 'required_without_all:content_id,song_id,episode_id|nullable|integer|exists:seasons,id',
            'episode_id' => 'required_without_all:content_id,song_id,season_id|nullable|integer|exists:episodes,id',
        ]);

        $attributes = match (true) {
            ! empty($validated['song_id']) => [
                'content_id' => Song::findOrFail($validated['song_id'])->content_id,
                'song_id' => $validated['song_id'],
                'season_id' => null,
                'episode_id' => null,
            ],
            ! empty($validated['season_id']) => [
                'content_id' => Season::with('series')->findOrFail($validated['season_id'])->series->content_id,
                'song_id' => null,
                'season_id' => $validated['season_id'],
                'episode_id' => null,
            ],
            ! empty($validated['episode_id']) => [
                'content_id' => Episode::with('season.series')->findOrFail($validated['episode_id'])->season->series->content_id,
                'song_id' => null,
                'season_id' => null,
                'episode_id' => $validated['episode_id'],
            ],
            default => [
                'content_id' => $this->downloadableContent($validated['content_id'])->id,
                'song_id' => null,
                'season_id' => null,
                'episode_id' => null,
            ],
        };

        $item = DownloadBasketItem::firstOrCreate(['user_id' => $request->user()->id, ...$attributes]);
        $item->load(['content:id,title,slug,type,poster_url', 'song', 'season', 'episode.season']);

        return response()->json([
            'message' => $item->wasRecentlyCreated ? 'Agregado a la cesta' : 'Ya estaba en la cesta',
            'data' => $item,
        ], $item->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Quitar un elemento de la cesta
     * DELETE /api/users/me/download-basket/{item}
     */
    public function destroy(Request $request, DownloadBasketItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        $item->delete();

        return response()->json(['message' => 'Eliminado de la cesta']);
    }

    private function downloadableContent(int $contentId): Content
    {
        $content = Content::findOrFail($contentId);

        if (! in_array($content->type, self::DOWNLOADABLE_TYPES, true)) {
            throw ValidationException::withMessages([
                'content_id' => 'Las series se agregan a la cesta por temporada o por episodio.',
            ]);
        }

        return $content;
    }
}
