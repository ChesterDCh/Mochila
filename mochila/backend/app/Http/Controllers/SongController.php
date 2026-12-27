<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Content;
use App\Models\Song;
use App\Services\CollectionAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SongController extends Controller
{
    public function __construct(private readonly CollectionAssignmentService $collections) {}

    /**
     * Listar todas las canciones/álbumes
     * GET /api/songs
     */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 20);
        $type = $request->input('type', 'music'); // music o album

        $query = Content::whereIn('type', ['music', 'album'])
            ->with(['songs', 'genre:id,name,slug', 'creator:id,name']);

        if ($type) {
            $query->where('type', $type);
        }

        $content = $query->where('is_active', true)->paginate($perPage);

        return response()->json([
            'message' => 'Contenido musical obtenido exitosamente',
            'data' => $content,
        ]);
    }

    /**
     * Ver un álbum o canción específica
     * GET /api/songs/{content}
     */
    public function show(Content $content)
    {
        if (! in_array($content->type, ['music', 'album'])) {
            return response()->json([
                'message' => 'Este contenido no es música o álbum',
            ], 400);
        }

        $content->load([
            'songs' => fn ($query) => $query->orderBy('track_number')->with('mediaFiles'),
            'genre:id,name,slug',
            'creator:id,name',
            'collections:id,name,slug',
        ]);

        return response()->json([
            'message' => 'Contenido obtenido exitosamente',
            'data' => $content,
        ]);
    }

    /**
     * Crear un nuevo álbum o música (Solo Admin/Moderador)
     * POST /api/songs (multipart si trae "poster": la portada del álbum,
     * p. ej. el cover.jpg de la carpeta subida desde el panel)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'type' => 'nullable|in:music,album',
            // Cada álbum va en una colección de música
            'collection_id' => 'required|integer|exists:collections,id',
            'genre_id' => 'nullable|exists:genres,id',
            'poster' => 'nullable|image|max:5120',
            'poster_url' => 'nullable|url',
            'backdrop_url' => 'nullable|url',
            'release_year' => 'nullable|integer|min:1900',
            'rating' => 'nullable|numeric|between:0,10',
            'is_active' => 'nullable|boolean',
        ]);

        if ($request->hasFile('poster')) {
            $validated['poster_url'] = $request->file('poster')->store('posters', 'public');
        }
        unset($validated['poster']);

        $validated['type'] = $validated['type'] ?? 'album';
        $validated['slug'] = $this->generateUniqueSlug($validated['title']);
        $validated['user_id'] = $request->user()->id;
        $validated['is_active'] = $validated['is_active'] ?? true;

        $collection = Collection::findOrFail($validated['collection_id']);
        unset($validated['collection_id']);

        $content = DB::transaction(function () use ($validated, $collection) {
            $content = Content::create($validated);
            $this->collections->assign($content, $collection);

            return $content->load('collections:id,name,slug');
        });

        return response()->json([
            'message' => 'Contenido musical creado exitosamente',
            'data' => $content,
        ], 201);
    }

    /**
     * Actualizar álbum o música (Solo Admin/Moderador o propietario)
     * PUT /api/songs/{content}
     */
    public function update(Request $request, Content $content)
    {
        if (! in_array($content->type, ['music', 'album'])) {
            return response()->json([
                'message' => 'Este contenido no es música o álbum',
            ], 400);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string|max:1000',
            'collection_id' => 'sometimes|required|integer|exists:collections,id',
            'genre_id' => 'sometimes|nullable|exists:genres,id',
            'poster' => 'sometimes|nullable|image|max:5120',
            'poster_url' => 'sometimes|nullable|url',
            'backdrop_url' => 'sometimes|nullable|url',
            'release_year' => 'sometimes|nullable|integer|min:1900',
            'rating' => 'sometimes|nullable|numeric|between:0,10',
            'is_active' => 'sometimes|boolean',
        ]);

        $oldPoster = $content->poster_url;
        if ($request->hasFile('poster')) {
            $validated['poster_url'] = $request->file('poster')->store('posters', 'public');
        }
        unset($validated['poster']);

        $collection = isset($validated['collection_id']) ? Collection::findOrFail($validated['collection_id']) : null;
        unset($validated['collection_id']);

        DB::transaction(function () use ($content, $validated, $collection) {
            $content->update($validated);
            if ($collection) {
                $this->collections->assign($content, $collection);
            }
        });
        $content->load('collections:id,name,slug');

        // Portada reemplazada: se borra la anterior del disco (si era un archivo subido)
        if ($oldPoster !== $content->poster_url && ($oldPath = Content::storagePathFromUrl($oldPoster))) {
            Storage::disk('public')->delete($oldPath);
        }

        return response()->json([
            'message' => 'Contenido actualizado exitosamente',
            'data' => $content,
        ]);
    }

    /**
     * Eliminar álbum o música (Solo Admin o propietario)
     * DELETE /api/songs/{content}
     */
    public function destroy(Request $request, Content $content)
    {
        if (! in_array($content->type, ['music', 'album'])) {
            return response()->json([
                'message' => 'Este contenido no es música o álbum',
            ], 400);
        }

        $content->delete();

        return response()->json([
            'message' => 'Contenido eliminado exitosamente',
        ]);
    }

    /**
     * Agregar canción a un álbum
     * POST /api/songs/{content}/tracks
     */
    public function addTrack(Request $request, Content $content)
    {
        if ($content->type !== 'album') {
            return response()->json([
                'message' => 'Solo se pueden agregar canciones a álbumes',
            ], 400);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'artist' => 'required|string|max:255',
            'track_number' => 'required|integer|min:1',
            'duration' => 'nullable|integer|min:1',
        ]);

        // Verificar que no exista ya ese número de track
        $existingTrack = $content->songs()->where('track_number', $validated['track_number'])->first();
        if ($existingTrack) {
            return response()->json([
                'message' => 'Ya existe una canción con ese número de track',
            ], 422);
        }

        $validated['content_id'] = $content->id;
        $validated['views_count'] = 0;

        $song = Song::create($validated);

        return response()->json([
            'message' => 'Canción agregada exitosamente',
            'data' => $song,
        ], 201);
    }

    /**
     * Actualizar canción
     * PUT /api/tracks/{song}
     */
    public function updateTrack(Request $request, Song $song)
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'artist' => 'sometimes|string|max:255',
            'track_number' => 'sometimes|integer|min:1',
            'duration' => 'sometimes|nullable|integer|min:1',
        ]);

        $song->update($validated);

        return response()->json([
            'message' => 'Canción actualizada exitosamente',
            'data' => $song,
        ]);
    }

    /**
     * Eliminar canción
     * DELETE /api/tracks/{song}
     */
    public function destroyTrack(Song $song)
    {
        $song->delete();

        return response()->json([
            'message' => 'Canción eliminada exitosamente',
        ]);
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'album';
        $slug = $base;
        $i = 1;

        while (Content::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
