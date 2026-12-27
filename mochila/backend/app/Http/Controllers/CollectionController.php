<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Content;
use App\Models\User;
use App\Services\CollectionAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CollectionController extends Controller
{
    /** Secciones (content_types) que puede abarcar una colección. */
    private const SECTIONS = 'movie,serie,music,document,archive';

    /**
     * Listar colecciones del usuario autenticado
     * GET /api/collections/my-collections
     */
    public function myCollections(Request $request)
    {
        $collections = Collection::where('user_id', $request->user()->id)
            ->with('contents:id,title,type', 'collaborators:id,name,email')
            ->paginate(15);

        return response()->json([
            'message' => 'Colecciones obtenidas exitosamente',
            'data' => $collections
        ]);
    }

    /**
     * Listar todas las colecciones (solo activas y públicas)
     * GET /api/collections
     */
    public function index(Request $request)
    {
        $query = Collection::query();

        // El panel de administración necesita ver también las inactivas y las
        // pide con ?include_inactive=1; el front público (aunque un admin tenga
        // sesión iniciada en él) solo ve las activas. Ruta pública (fuera de
        // auth:sanctum): el usuario se lee del token con el guard sanctum.
        $includeInactive = $request->boolean('include_inactive')
            && $request->user('sanctum')?->hasAnyRole(['administrador', 'moderador']);
        if (!$includeInactive) {
            $query->where('is_active', true);
        }

        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Subcategorías de una sección (Películas, Series, Música): ?content_type=movie
        // Una colección puede pertenecer a varias secciones (content_types es un array).
        if ($request->filled('content_type')) {
            $request->validate(['content_type' => 'in:'.self::SECTIONS]);
            $query->whereJsonContains('content_types', $request->content_type);
        }

        $orderBy = in_array($request->get('order_by'), ['position', 'name', 'created_at', 'views_count'], true)
            ? $request->get('order_by') : 'position';
        $direction = $request->get('direction') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($orderBy, $direction);

        $collections = $query->with('creator:id,name', 'contents:id,title,type')
            ->withCount('contents')
            ->paginate($request->input('per_page', 15));

        return response()->json([
            'message' => 'Colecciones obtenidas exitosamente',
            'data' => $collections
        ]);
    }

    /**
     * Ver detalle de una colección
     * GET /api/collections/{collection}
     */
    public function show(Request $request, Collection $collection)
    {
        $user = $request->user('sanctum');
        if (!$collection->is_active && !($user && ($collection->isOwner($user) || $user->hasAnyRole(['administrador', 'moderador'])))) {
            return response()->json([
                'message' => 'Colección no encontrada'
            ], 404);
        }

        $collection->load([
            'creator:id,name,email',
            'contents' => function ($query) {
                // Selección completa: ContentCard (frontend) necesita slug/release_year/
                // rating/genre además de title/type/poster_url para armar el link y los metadatos.
                $query->select('contents.id', 'contents.title', 'contents.slug', 'contents.type', 'contents.poster_url', 'contents.release_year', 'contents.rating', 'contents.genre_id')
                    ->with('genre:id,name,slug');
            },
            'collaborators:id,name,email'
        ]);

        return response()->json([
            'message' => 'Colección obtenida exitosamente',
            'data' => $collection
        ]);
    }

    /**
     * Crear una nueva colección (Solo Admin y Moderador)
     * POST /api/collections
     */
    public function store(Request $request)
    {
        if (!$request->user()->hasAnyRole(['administrador', 'moderador'])) {
            return response()->json([
                'message' => 'No tienes permiso para crear colecciones'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'content_types' => 'nullable|array',
            'content_types.*' => 'distinct|in:'.self::SECTIONS,
            'description' => 'nullable|string|max:1000',
            'image' => 'nullable|image|max:5120',
            'banner' => 'nullable|image|max:8192',
            'icon' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
            'position' => 'nullable|integer|min:1',
        ]);

        // Sin tipos seleccionados = colección mixta.
        if (array_key_exists('content_types', $validated) && empty($validated['content_types'])) {
            $validated['content_types'] = null;
        }

        if ($request->hasFile('image')) {
            $validated['image_url'] = $request->file('image')->store('collections', 'public');
        }
        unset($validated['image']);

        if ($request->hasFile('banner')) {
            $validated['banner_url'] = $request->file('banner')->store('collections', 'public');
        }
        unset($validated['banner']);

        $validated['slug'] = Str::slug($validated['name']);
        $counter = 1;
        while (Collection::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = Str::slug($validated['name']) . '-' . $counter;
            $counter++;
        }

        $validated['user_id'] = $request->user()->id;
        $validated['is_active'] = $validated['is_active'] ?? true;

        $collection = Collection::create($validated);

        return response()->json([
            'message' => 'Colección creada exitosamente',
            'data' => $collection
        ], 201);
    }

    /**
     * Actualizar una colección
     * PUT /api/collections/{collection}
     */
    public function update(Request $request, Collection $collection)
    {
        if (!$collection->isOwner($request->user()) && !$request->user()->hasRole('administrador')) {
            return response()->json([
                'message' => 'No tienes permiso para actualizar esta colección'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'content_types' => 'sometimes|nullable|array',
            'content_types.*' => 'distinct|in:'.self::SECTIONS,
            'description' => 'sometimes|nullable|string|max:1000',
            'image' => 'nullable|image|max:5120',
            'banner' => 'nullable|image|max:8192',
            'icon' => 'sometimes|nullable|string|max:50',
            'is_active' => 'sometimes|boolean',
            'position' => 'sometimes|nullable|integer|min:1',
        ]);

        // Sin tipos seleccionados = colección mixta.
        if (array_key_exists('content_types', $validated) && empty($validated['content_types'])) {
            $validated['content_types'] = null;
        }

        if ($request->hasFile('image')) {
            $validated['image_url'] = $request->file('image')->store('collections', 'public');
        }
        unset($validated['image']);

        if ($request->hasFile('banner')) {
            $validated['banner_url'] = $request->file('banner')->store('collections', 'public');
        }
        unset($validated['banner']);

        if (isset($validated['name']) && $validated['name'] !== $collection->name) {
            $validated['slug'] = Str::slug($validated['name']);
            $counter = 1;
            while (Collection::where('slug', $validated['slug'])->where('id', '!=', $collection->id)->exists()) {
                $validated['slug'] = Str::slug($validated['name']) . '-' . $counter;
                $counter++;
            }
        }

        $collection->update($validated);

        return response()->json([
            'message' => 'Colección actualizada exitosamente',
            'data' => $collection
        ]);
    }

    /**
     * Eliminar una colección
     * DELETE /api/collections/{collection}
     */
    public function destroy(Request $request, Collection $collection)
    {
        if (!$collection->isOwner($request->user()) && !$request->user()->hasRole('administrador')) {
            return response()->json([
                'message' => 'No tienes permiso para eliminar esta colección'
            ], 403);
        }

        $collection->delete();

        return response()->json([
            'message' => 'Colección eliminada exitosamente'
        ]);
    }

    /**
     * Agregar contenido a una colección
     * POST /api/collections/{collection}/add-content
     */
    public function addContent(Request $request, Collection $collection)
    {
        if (!$collection->canUserEdit($request->user())) {
            return response()->json([
                'message' => 'No tienes permiso para agregar contenido a esta colección'
            ], 403);
        }

        $validated = $request->validate([
            'content_id' => 'required|exists:contents,id',
            'position' => 'nullable|integer|min:1',
        ]);

        if ($collection->contents()->where('content_id', $validated['content_id'])->exists()) {
            return response()->json([
                'message' => 'Este contenido ya está en la colección'
            ], 422);
        }

        // Un contenido pertenece a una sola colección: agregarlo aquí lo saca de la anterior
        $content = Content::findOrFail($validated['content_id']);
        app(CollectionAssignmentService::class)->assign($content, $collection, $validated['position'] ?? null);

        return response()->json([
            'message' => 'Contenido agregado exitosamente',
            'data' => $collection->load('contents')
        ]);
    }

    /**
     * Eliminar contenido de una colección
     * DELETE /api/collections/{collection}/remove-content/{content}
     */
    public function removeContent(Request $request, Collection $collection, Content $content)
    {
        if (!$collection->canUserEdit($request->user())) {
            return response()->json([
                'message' => 'No tienes permiso para remover contenido'
            ], 403);
        }

        $collection->contents()->detach($content->id);

        return response()->json([
            'message' => 'Contenido removido exitosamente'
        ]);
    }

    /**
     * Reordenar contenido en una colección
     * PUT /api/collections/{collection}/reorder-content
     */
    public function reorderContent(Request $request, Collection $collection)
    {
        if (!$collection->canUserEdit($request->user())) {
            return response()->json([
                'message' => 'No tienes permiso para reordenar contenido'
            ], 403);
        }

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.content_id' => 'required|exists:contents,id',
            'items.*.position' => 'required|integer|min:1',
        ]);

        foreach ($validated['items'] as $item) {
            $collection->contents()
                ->where('content_id', $item['content_id'])
                ->updateExistingPivot($item['content_id'], ['position' => $item['position']]);
        }

        return response()->json([
            'message' => 'Contenido reordenado exitosamente',
            'data' => $collection->load('contents')
        ]);
    }

    /**
     * Asignar moderador/colaborador a una colección
     * POST /api/collections/{collection}/assign-collaborator
     */
    public function assignCollaborator(Request $request, Collection $collection)
    {
        if (!$collection->isOwner($request->user()) && !$request->user()->hasRole('administrador')) {
            return response()->json([
                'message' => 'No tienes permiso para asignar colaboradores'
            ], 403);
        }

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|in:editor,viewer',
        ]);

        if ($validated['user_id'] === $collection->user_id) {
            return response()->json([
                'message' => 'No puedes asignar como colaborador al propietario'
            ], 422);
        }

        if ($collection->collaborators()->where('users.id', $validated['user_id'])->exists()) {
            return response()->json([
                'message' => 'Este usuario ya es colaborador en esta colección'
            ], 422);
        }

        $collection->collaborators()->attach($validated['user_id'], [
            'role' => $validated['role']
        ]);

        return response()->json([
            'message' => 'Colaborador asignado exitosamente',
            'data' => $collection->load('collaborators')
        ]);
    }

    /**
     * Actualizar rol de colaborador
     * PUT /api/collections/{collection}/update-collaborator/{user}
     */
    public function updateCollaborator(Request $request, Collection $collection, User $user)
    {
        if (!$collection->isOwner($request->user()) && !$request->user()->hasRole('administrador')) {
            return response()->json([
                'message' => 'No tienes permiso para actualizar colaboradores'
            ], 403);
        }

        $validated = $request->validate([
            'role' => 'required|in:editor,viewer',
        ]);

        if (!$collection->collaborators()->where('users.id', $user->id)->exists()) {
            return response()->json([
                'message' => 'Este usuario no es colaborador de esta colección'
            ], 404);
        }

        $collection->collaborators()->updateExistingPivot($user->id, [
            'role' => $validated['role']
        ]);

        return response()->json([
            'message' => 'Rol de colaborador actualizado exitosamente',
            'data' => $collection->load('collaborators')
        ]);
    }

    /**
     * Remover colaborador de una colección
     * DELETE /api/collections/{collection}/remove-collaborator/{user}
     */
    public function removeCollaborator(Request $request, Collection $collection, User $user)
    {
        if (!$collection->isOwner($request->user()) && !$request->user()->hasRole('administrador')) {
            return response()->json([
                'message' => 'No tienes permiso para remover colaboradores'
            ], 403);
        }

        if (!$collection->collaborators()->where('users.id', $user->id)->exists()) {
            return response()->json([
                'message' => 'Este usuario no es colaborador de esta colección'
            ], 404);
        }

        $collection->collaborators()->detach($user->id);

        return response()->json([
            'message' => 'Colaborador removido exitosamente'
        ]);
    }

    /**
     * Listar colaboradores de una colección
     * GET /api/collections/{collection}/collaborators
     */
    public function getCollaborators(Request $request, Collection $collection)
    {
        if (!$collection->canUserView($request->user())) {
            return response()->json([
                'message' => 'No tienes permiso para ver los colaboradores'
            ], 403);
        }

        $collaborators = $collection->collaborators()
            ->with(['pivot' => function ($query) {
                $query->select('user_id', 'role', 'created_at');
            }])
            ->get();

        return response()->json([
            'message' => 'Colaboradores obtenidos exitosamente',
            'data' => $collaborators
        ]);
    }
}