<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Content;
use App\Models\Song;
use Illuminate\Http\Request;

class PlaylistController extends Controller
{
    /**
     * Listar playlists públicas
     * GET /api/playlists
     */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        
        $playlists = Playlist::where('is_public', true)
            ->when($request->filled('kind'), fn ($query) => $query->where('kind', $request->input('kind')))
            ->with('user:id,name')
            ->withCount(['items', 'songs'])
            ->paginate($perPage);

        return response()->json([
            'message' => 'Playlists públicas obtenidas exitosamente',
            'data' => $playlists
        ]);
    }

    /**
     * Mis playlists
     * GET /api/playlists/my-playlists
     */
    public function myPlaylists(Request $request)
    {
        $playlists = Playlist::where('user_id', $request->user()->id)
            ->when($request->filled('kind'), fn ($query) => $query->where('kind', $request->input('kind')))
            ->with([
                'items.content:id,title,slug,type,poster_url',
                'songs:id,content_id,title,artist,duration',
                'songs.content:id,title,slug,poster_url',
            ])
            ->withCount(['items', 'songs'])
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Tus playlists obtenidas exitosamente',
            'data' => $playlists
        ]);
    }

    /**
     * Ver una playlist específica
     * GET /api/playlists/{playlist}
     */
    public function show(Request $request, Playlist $playlist)
    {
        // Verificar si es pública o del usuario (ruta pública: el usuario solo
        // existe si el visitante manda su token)
        if (!$playlist->is_public && $playlist->user_id !== $request->user('sanctum')?->id) {
            return response()->json([
                'message' => 'No tienes permiso para ver esta playlist'
            ], 403);
        }

        $playlist->load([
            'user:id,name',
            'items.content.genre:id,name,slug',
            'songs.mediaFiles',
            'songs.content:id,title,slug,type,poster_url',
        ]);

        return response()->json([
            'message' => 'Playlist obtenida exitosamente',
            'data' => $playlist
        ]);
    }

    /**
     * Crear una nueva playlist
     * POST /api/playlists
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'kind' => 'nullable|in:content,music',
            'description' => 'nullable|string|max:1000',
            'is_public' => 'nullable|boolean',
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['kind'] = $validated['kind'] ?? 'content';
        $validated['is_public'] = $validated['is_public'] ?? false;

        $playlist = Playlist::create($validated);

        return response()->json([
            'message' => 'Playlist creada exitosamente',
            'data' => $playlist
        ], 201);
    }

    /**
     * Actualizar playlist
     * PUT /api/playlists/{playlist}
     */
    public function update(Request $request, Playlist $playlist)
    {
        if ($playlist->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para actualizar esta playlist'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string|max:1000',
            'is_public' => 'sometimes|boolean',
        ]);

        $playlist->update($validated);

        return response()->json([
            'message' => 'Playlist actualizada exitosamente',
            'data' => $playlist
        ]);
    }

    /**
     * Eliminar playlist
     * DELETE /api/playlists/{playlist}
     */
    public function destroy(Request $request, Playlist $playlist)
    {
        if ($playlist->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para eliminar esta playlist'
            ], 403);
        }

        $playlist->delete();

        return response()->json([
            'message' => 'Playlist eliminada exitosamente'
        ]);
    }

    /**
     * Agregar contenido a playlist
     * POST /api/playlists/{playlist}/add-content
     */
    public function addContent(Request $request, Playlist $playlist)
    {
        if ($playlist->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para modificar esta playlist'
            ], 403);
        }

        if ($playlist->isMusic()) {
            return response()->json([
                'message' => 'Esta es una playlist de música: agrégale canciones'
            ], 422);
        }

        $validated = $request->validate([
            'content_id' => 'required|exists:contents,id',
            'position' => 'nullable|integer|min:0',
        ]);

        // Verificar si ya existe en la playlist
        $exists = $playlist->items()->where('content_id', $validated['content_id'])->exists();
        if ($exists) {
            return response()->json([
                'message' => 'Este contenido ya está en la playlist'
            ], 422);
        }

        // Si no se proporciona posición, agregar al final
        if (!isset($validated['position'])) {
            $validated['position'] = $playlist->items()->max('position') + 1;
        }

        $validated['playlist_id'] = $playlist->id;
        
        $item = PlaylistItem::create($validated);
        $item->load('content');

        return response()->json([
            'message' => 'Contenido agregado a la playlist exitosamente',
            'data' => $item
        ], 201);
    }

    /**
     * Eliminar contenido de playlist
     * DELETE /api/playlists/{playlist}/remove-content/{content}
     */
    public function removeContent(Request $request, Playlist $playlist, Content $content)
    {
        if ($playlist->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para modificar esta playlist'
            ], 403);
        }

        $item = $playlist->items()->where('content_id', $content->id)->first();
        
        if (!$item) {
            return response()->json([
                'message' => 'Este contenido no está en la playlist'
            ], 404);
        }

        $item->delete();

        return response()->json([
            'message' => 'Contenido eliminado de la playlist exitosamente'
        ]);
    }

    /**
     * Reordenar contenido en playlist
     * PUT /api/playlists/{playlist}/reorder
     */
    public function reorder(Request $request, Playlist $playlist)
    {
        if ($playlist->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para modificar esta playlist'
            ], 403);
        }

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:playlist_items,id',
            'items.*.position' => 'required|integer|min:0',
        ]);

        foreach ($validated['items'] as $itemData) {
            PlaylistItem::where('id', $itemData['id'])
                ->where('playlist_id', $playlist->id)
                ->update(['position' => $itemData['position']]);
        }

        return response()->json([
            'message' => 'Playlist reordenada exitosamente'
        ]);
    }

    /**
     * Agregar canción a una playlist de música
     * POST /api/playlists/{playlist}/songs
     */
    public function addSong(Request $request, Playlist $playlist)
    {
        if ($response = $this->denyUnlessOwnedMusic($request, $playlist)) {
            return $response;
        }

        $validated = $request->validate([
            'song_id' => 'required|exists:songs,id',
        ]);

        if ($playlist->songs()->whereKey($validated['song_id'])->exists()) {
            return response()->json([
                'message' => 'Esta canción ya está en la playlist'
            ], 422);
        }

        $position = (int) $playlist->songs()->max('playlist_songs.position') + 1;
        $playlist->songs()->attach($validated['song_id'], ['position' => $position]);

        return response()->json([
            'message' => 'Canción agregada a la playlist exitosamente',
            'data' => Song::with('content:id,title,slug,poster_url')->find($validated['song_id']),
        ], 201);
    }

    /**
     * Quitar canción de una playlist de música
     * DELETE /api/playlists/{playlist}/songs/{song}
     */
    public function removeSong(Request $request, Playlist $playlist, Song $song)
    {
        if ($response = $this->denyUnlessOwnedMusic($request, $playlist)) {
            return $response;
        }

        if (! $playlist->songs()->detach($song->id)) {
            return response()->json([
                'message' => 'Esta canción no está en la playlist'
            ], 404);
        }

        return response()->json([
            'message' => 'Canción quitada de la playlist exitosamente'
        ]);
    }

    /**
     * Reordenar las canciones: song_ids en el orden nuevo
     * PUT /api/playlists/{playlist}/songs/reorder
     */
    public function reorderSongs(Request $request, Playlist $playlist)
    {
        if ($response = $this->denyUnlessOwnedMusic($request, $playlist)) {
            return $response;
        }

        $validated = $request->validate([
            'song_ids' => 'required|array',
            'song_ids.*' => 'integer',
        ]);

        foreach (array_values($validated['song_ids']) as $position => $songId) {
            $playlist->songs()->updateExistingPivot($songId, ['position' => $position + 1]);
        }

        return response()->json([
            'message' => 'Playlist reordenada exitosamente'
        ]);
    }

    private function denyUnlessOwnedMusic(Request $request, Playlist $playlist)
    {
        if ($playlist->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'No tienes permiso para modificar esta playlist'
            ], 403);
        }

        if (! $playlist->isMusic()) {
            return response()->json([
                'message' => 'Solo las playlists de música admiten canciones'
            ], 422);
        }

        return null;
    }
}
