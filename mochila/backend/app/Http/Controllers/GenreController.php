<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use Illuminate\Http\Request;

class GenreController extends Controller
{
    /**
     * Listar todos los géneros
     * GET /api/genres
     *
     * Sin parámetros de paginación devuelve el listado completo (lo usan los
     * selectores de género y los filtros del catálogo). Si se envía `page`
     * o `per_page` (panel de administración), se pagina como el resto de
     * los listados admin.
     */
    public function index(Request $request)
    {
        $query = Genre::withCount('taggedContents as contents_count');

        if ($request->has('page') || $request->filled('per_page')) {
            $genres = $query->paginate($request->input('per_page', 15));
        } else {
            $genres = $query->get();
        }

        return response()->json([
            'message' => 'Géneros obtenidos exitosamente',
            'data' => $genres
        ]);
    }

    /**
     * Ver un género específico
     * GET /api/genres/{genre}
     */
    public function show(Genre $genre)
    {
        $genre->loadCount('taggedContents as contents_count');

        return response()->json([
            'message' => 'Género obtenido exitosamente',
            'data' => $genre
        ]);
    }

    /**
     * Crear un nuevo género (Solo Admin/Moderador)
     * POST /api/genres
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:genres,name',
            'slug' => 'nullable|string|max:255|unique:genres,slug',
            'description' => 'nullable|string|max:500',
            'icon_url' => 'nullable|url',
        ]);

        // Auto-generar slug si no se proporciona
        if (!isset($validated['slug'])) {
            $validated['slug'] = \Illuminate\Support\Str::slug($validated['name']);
        }

        $genre = Genre::create($validated);

        return response()->json([
            'message' => 'Género creado exitosamente',
            'data' => $genre
        ], 201);
    }

    /**
     * Actualizar un género (Solo Admin/Moderador)
     * PUT /api/genres/{genre}
     */
    public function update(Request $request, Genre $genre)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255|unique:genres,name,' . $genre->id,
            'slug' => 'sometimes|string|max:255|unique:genres,slug,' . $genre->id,
            'description' => 'sometimes|nullable|string|max:500',
            'icon_url' => 'sometimes|nullable|url',
        ]);

        $genre->update($validated);

        return response()->json([
            'message' => 'Género actualizado exitosamente',
            'data' => $genre
        ]);
    }

    /**
     * Eliminar un género (Solo Admin)
     * DELETE /api/genres/{genre}
     */
    public function destroy(Genre $genre)
    {
        // Verificar si hay contenido asociado (como género principal o secundario)
        if ($genre->contents()->exists() || $genre->taggedContents()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar el género porque tiene contenido asociado'
            ], 422);
        }

        $genre->delete();

        return response()->json([
            'message' => 'Género eliminado exitosamente'
        ]);
    }

    /**
     * Obtener contenido de un género
     * GET /api/genres/{genre}/content
     */
    public function getContent(Genre $genre, Request $request)
    {
        $perPage = $request->input('per_page', 15);
        
        $content = $genre->contents()
            ->with('genre:id,name,slug')
            ->where('is_active', true)
            ->orderByDesc('release_year')
            ->paginate($perPage);

        return response()->json([
            'message' => 'Contenido del género obtenido exitosamente',
            'genre' => [
                'id' => $genre->id,
                'name' => $genre->name,
                'slug' => $genre->slug,
                'description' => $genre->description
            ],
            'data' => $content
        ]);
    }
}
