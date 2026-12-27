<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Content;
use App\Models\ContentReaction;
use App\Models\Rating;
use App\Models\Series;
use App\Models\User;
use App\Services\CollectionAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContentController extends Controller
{
    /** Tipos de contenido; document y archive (compactados) no se reproducen, solo se descargan. */
    private const TYPES = 'movie,serie,album,music,document,archive';

    public function __construct(private readonly CollectionAssignmentService $collections) {}

    /**
     * Listar todo el contenido (Solo Admin/Moderador) - para el panel de administración
     * GET /api/content
     */
    public function index(Request $request)
    {
        // En series, likes/dislikes suman las reacciones de todos sus episodios
        $query = Content::with(['genre:id,name', 'genres:id,name', 'creator:id,name', 'series', 'collections:id,name', 'mediaFiles:id,content_id,disk,file_size,file_format'])
            ->withCount('mediaFiles')
            ->withCount(ContentReaction::counts());

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        // Varios tipos a la vez (buscador de contenido de una colección): ?types[]=movie&types[]=serie
        if ($request->filled('types')) {
            $request->validate([
                'types' => 'array',
                'types.*' => 'in:'.self::TYPES,
            ]);
            $query->whereIn('type', $request->input('types'));
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->input('search') . '%');
        }

        $content = $query->orderByDesc('created_at')->paginate($request->input('per_page', 15));
        $content->getCollection()->each->append('created_by');

        return response()->json([
            'message' => 'Contenido obtenido exitosamente',
            'data' => $content
        ]);
    }

    /**
     * Catálogo público (portada, listados por tipo, búsqueda y relacionados del front)
     * GET /api/catalog?type=&genre=&year=&collection=&search=&sort=recientes|populares|mejor-valoradas
     */
    public function catalog(Request $request)
    {
        $validated = $request->validate([
            'type' => 'nullable|in:'.self::TYPES,
            'genre' => 'nullable|string|max:255',
            'year' => 'nullable|integer|min:1900|max:2100',
            'collection' => 'nullable|string|max:255',
            'search' => 'nullable|string|max:255',
            'sort' => 'nullable|in:recientes,populares,mejor-valoradas',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Content::where('is_active', true)->with('genre:id,name,slug');

        if (!empty($validated['type'])) {
            // El front agrupa álbumes y canciones bajo "Música"
            $query->whereIn('type', $validated['type'] === 'music' ? ['music', 'album'] : [$validated['type']]);
        }

        // Años con contenido en la sección, para el selector de año del front
        // (antes de los demás filtros: así el selector no se vacía al filtrar)
        $years = (clone $query)->whereNotNull('release_year')
            ->distinct()->orderByDesc('release_year')->pluck('release_year');

        if (!empty($validated['year'])) {
            $query->where('release_year', $validated['year']);
        }

        if (!empty($validated['collection'])) {
            $query->whereHas('collections', fn ($c) => $c->where('collections.slug', $validated['collection'])->where('collections.is_active', true));
        }

        if (!empty($validated['genre'])) {
            $query->where(function ($q) use ($validated) {
                $q->whereHas('genre', fn ($g) => $g->where('slug', $validated['genre']))
                    ->orWhereHas('genres', fn ($g) => $g->where('slug', $validated['genre']));
            });
        }

        if (!empty($validated['search'])) {
            $term = '%' . $validated['search'] . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhereHas('genre', fn ($g) => $g->where('name', 'like', $term));
            });
        }

        match ($validated['sort'] ?? 'recientes') {
            'populares' => $query->orderByDesc('views_count'),
            'mejor-valoradas' => $query->orderByDesc('rating'),
            default => $query->orderByDesc('release_year')->orderByDesc('created_at'),
        };

        return response()->json([
            'message' => 'Contenido obtenido exitosamente',
            'data' => $query->paginate($validated['per_page'] ?? 18),
            'years' => $years,
        ]);
    }

    /**
     * Mi contenido (El contenido que he subido)
     * GET /api/my-content
     */
    public function myContent(Request $request)
    {
        $content = Content::where('user_id', $request->user()->id)
            ->with('genre:id,name', 'mediaFiles:id,content_id,quality')
            ->paginate(15);

        return response()->json([
            'message' => 'Tu contenido obtenido exitosamente',
            'data' => $content
        ]);
    }

    /**
     * Ver contenido de un usuario específico (Solo Admin/Moderador)
     * GET /api/users/{user}/content
     */
    public function userContent(Request $request, User $user)
    {
        if (!$request->user()->hasAnyRole(['administrador', 'moderador'])) {
            if ($request->user()->id !== $user->id) {
                return response()->json([
                    'message' => 'No tienes permiso para ver este contenido'
                ], 403);
            }
        }

        $content = Content::where('user_id', $user->id)
            ->with('genre:id,name', 'mediaFiles:id,content_id,quality')
            ->paginate(15);

        return response()->json([
            'message' => "Contenido de {$user->name} obtenido exitosamente",
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email
            ],
            'data' => $content
        ]);
    }

    /**
     * Ver detalle de un contenido (Público)
     * GET /api/content/{content}
     */
    public function show(Request $request, Content $content)
    {
        // Ruta pública: el usuario solo existe si el visitante manda su token
        $user = $request->user('sanctum');

        if (!$content->is_active && !$user?->hasAnyRole(['administrador', 'moderador'])) {
            return response()->json(['message' => 'Contenido no encontrado'], 404);
        }

        $content->load([
            'creator:id,name',
            'genre:id,name,slug',
            'genres:id,name,slug',
            'mediaFiles:id,content_id,disk,file_path,hls_path,hls_status,file_size,file_format,quality,status,duration',
            'subtitles:id,content_id,language,file_path,format,is_default',
            'collections:id,name,slug',
        ]);

        $content->user_rating = $user
            ? Rating::where('user_id', $user->id)->where('content_id', $content->id)->value('rating')
            : null;
        $content->ratings_count = $content->ratings()->count();

        return response()->json([
            'message' => 'Contenido obtenido exitosamente',
            'data' => $content
        ]);
    }

    /**
     * Crear contenido (Solo Admin y Moderador)
     * POST /api/content
     */
    public function store(Request $request)
    {
        if (!$request->user()->hasAnyRole(['administrador', 'moderador'])) {
            return response()->json([
                'message' => 'No tienes permiso para crear contenido'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'type' => 'required|in:'.self::TYPES,
            // Cada contenido va en una colección (en series, la serie entera)
            'collection_id' => 'required|integer|exists:collections,id',
            // Documentos y compactados pueden no tener género
            'genre_ids' => 'required_unless:type,document,archive|array',
            'genre_ids.*' => 'integer|exists:genres,id',
            // Películas: el póster se genera del thumbnail del video, solo el banner es obligatorio.
            'poster' => 'required_if:type,serie|nullable|image|max:5120',
            'backdrop' => 'required_if:type,movie,serie|nullable|image|max:8192',
            'duration' => 'nullable|integer|min:1',
            'release_year' => 'nullable|integer|min:1900',
            'rating' => 'nullable|numeric|between:0,10',
            'is_active' => 'nullable|boolean',
            // Anuncios: null = hereda el ajuste global, false = sin anuncios
            'ads_enabled' => 'nullable|boolean',
            'ad_id' => 'nullable|integer|exists:ads,id',
            'archive_password' => 'nullable|string|max:255',
        ], $this->imageMessages());

        // Los anuncios solo los gestiona el administrador
        if (! $request->user()->hasRole('administrador')) {
            unset($validated['ads_enabled'], $validated['ad_id']);
        }

        $collection = Collection::findOrFail($validated['collection_id']);
        unset($validated['collection_id']);

        $validated['archive_password'] = $this->archivePassword($validated['type'], $validated['archive_password'] ?? null);

        $genreIds = $validated['genre_ids'] ?? [];
        unset($validated['genre_ids']);

        if ($request->hasFile('poster')) {
            $validated['poster_url'] = $request->file('poster')->store('posters', 'public');
        }
        unset($validated['poster']);

        if ($request->hasFile('backdrop')) {
            $validated['backdrop_url'] = $request->file('backdrop')->store('backdrops', 'public');
        }
        unset($validated['backdrop']);

        $validated['genre_id'] = $genreIds[0] ?? null;
        $validated['user_id'] = $request->user()->id;
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['slug'] = $this->generateUniqueSlug($validated['title']);

        $content = DB::transaction(function () use ($validated, $genreIds, $collection) {
            $content = Content::create($validated);
            $content->genres()->sync($genreIds);

            if ($content->type === 'serie') {
                Series::create([
                    'content_id' => $content->id,
                    'total_seasons' => 0,
                    'total_episodes' => 0,
                ]);
            }

            $this->collections->assign($content, $collection);

            return $content;
        });

        $content->load('genres:id,name', 'genre:id,name', 'series', 'collections:id,name,slug');
        $content->append('created_by');

        return response()->json([
            'message' => 'Contenido creado exitosamente',
            'data' => $content
        ], 201);
    }

    /**
     * Actualizar contenido (Admin y Moderador pueden editar cualquier contenido)
     * PUT /api/content/{content}
     */
    public function update(Request $request, Content $content)
    {
        $type = $request->input('type', $content->type);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string|max:1000',
            'type' => 'sometimes|in:'.self::TYPES,
            'collection_id' => 'sometimes|required|integer|exists:collections,id',
            'genre_ids' => [Rule::when(! in_array($type, ['document', 'archive'], true), 'min:1'), 'sometimes', 'array'],
            'genre_ids.*' => 'integer|exists:genres,id',
            // Solo se exige subir imagen si el contenido todavía no tiene una guardada.
            'poster' => [Rule::requiredIf(fn () => $type === 'serie' && ! $content->poster_url), 'nullable', 'image', 'max:5120'],
            'backdrop' => [Rule::requiredIf(fn () => in_array($type, ['movie', 'serie']) && ! $content->backdrop_url), 'nullable', 'image', 'max:8192'],
            'duration' => 'sometimes|nullable|integer|min:1',
            'release_year' => 'sometimes|nullable|integer|min:1900',
            'rating' => 'sometimes|nullable|numeric|between:0,10',
            'is_active' => 'sometimes|boolean',
            'ads_enabled' => 'sometimes|nullable|boolean',
            'ad_id' => 'sometimes|nullable|integer|exists:ads,id',
            'archive_password' => 'sometimes|nullable|string|max:255',
        ], $this->imageMessages());

        // Los anuncios solo los gestiona el administrador
        if (! $request->user()->hasRole('administrador')) {
            unset($validated['ads_enabled'], $validated['ad_id']);
        }

        $collection = isset($validated['collection_id']) ? Collection::findOrFail($validated['collection_id']) : null;
        unset($validated['collection_id']);

        if (array_key_exists('archive_password', $validated) || $type !== $content->type) {
            $validated['archive_password'] = $this->archivePassword($type, $validated['archive_password'] ?? $content->archive_password);
        }

        $genreIds = $validated['genre_ids'] ?? null;
        unset($validated['genre_ids']);

        if ($request->hasFile('poster')) {
            $validated['poster_url'] = $request->file('poster')->store('posters', 'public');
        }
        unset($validated['poster']);

        if ($request->hasFile('backdrop')) {
            $validated['backdrop_url'] = $request->file('backdrop')->store('backdrops', 'public');
        }
        unset($validated['backdrop']);

        if ($genreIds !== null) {
            $validated['genre_id'] = $genreIds[0] ?? null;
        }

        DB::transaction(function () use ($content, $validated, $genreIds, $collection) {
            $content->update($validated);

            if ($genreIds !== null) {
                $content->genres()->sync($genreIds);
            }

            if ($collection) {
                $this->collections->assign($content, $collection);
            }
        });

        $content->load('genres:id,name', 'genre:id,name', 'collections:id,name,slug');
        $content->append('created_by');

        return response()->json([
            'message' => 'Contenido actualizado exitosamente',
            'data' => $content
        ]);
    }

    /**
     * Eliminar contenido (Admin y Moderador pueden eliminar cualquier contenido)
     * DELETE /api/content/{content}
     */
    public function destroy(Request $request, Content $content)
    {
        $content->delete();

        return response()->json([
            'message' => 'Contenido eliminado exitosamente'
        ]);
    }

    /** Compactados: la contraseña indicada, o la por defecto si se deja vacía; el resto de tipos no la usa. */
    private function archivePassword(string $type, ?string $password): ?string
    {
        if ($type !== 'archive') {
            return null;
        }

        return filled($password) ? $password : config('downloads.default_archive_password');
    }

    private function imageMessages(): array
    {
        return [
            'poster.required' => 'El póster es obligatorio.',
            'poster.required_if' => 'El póster es obligatorio.',
            'backdrop.required' => 'El banner es obligatorio.',
            'backdrop.required_if' => 'El banner es obligatorio.',
            'collection_id.required' => 'Elige la colección a la que pertenece.',
            'genre_ids.required_unless' => 'Elige al menos un género.',
        ];
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'contenido';
        $slug = $base;
        $i = 1;

        while (Content::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}