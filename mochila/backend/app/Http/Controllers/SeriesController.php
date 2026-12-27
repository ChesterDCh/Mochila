<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ContentReaction;
use App\Models\Series;
use App\Models\Season;
use App\Models\Episode;
use App\Models\Subtitle;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SeriesController extends Controller
{
    /**
     * Listar todas las series
     * GET /api/series
     */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        
        $series = Content::where('type', 'serie')
            ->with(['series', 'genre:id,name,slug', 'creator:id,name'])
            ->where('is_active', true)
            ->paginate($perPage);

        return response()->json([
            'message' => 'Series obtenidas exitosamente',
            'data' => $series
        ]);
    }

    /**
     * Ver una serie específica con todas sus temporadas y episodios
     * GET /api/series/{content}
     */
    public function show(Content $content)
    {
        if ($content->type !== 'serie') {
            return response()->json([
                'message' => 'Este contenido no es una serie'
            ], 400);
        }

        $content->load([
            'series.seasons.episodes' => fn ($q) => $q->withCount(ContentReaction::counts()),
            'series.seasons.episodes.mediaFiles',
            'series.seasons.episodes.subtitles',
            'genre:id,name,slug',
            'creator:id,name'
        ]);

        return response()->json([
            'message' => 'Serie obtenida exitosamente',
            'data' => $content
        ]);
    }

    /**
     * Crear una nueva serie (Solo Admin/Moderador)
     * POST /api/series
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'genre_id' => 'required|exists:genres,id',
            'poster_url' => 'nullable|url',
            'backdrop_url' => 'nullable|url',
            'release_year' => 'nullable|integer|min:1900',
            'rating' => 'nullable|numeric|between:0,10',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['type'] = 'serie';
        $validated['user_id'] = $request->user()->id;
        $validated['is_active'] = $validated['is_active'] ?? true;

        $content = Content::create($validated);
        
        // Crear registro de serie
        $series = Series::create([
            'content_id' => $content->id,
            'total_seasons' => 0,
            'total_episodes' => 0,
        ]);

        $content->load('series', 'genre:id,name');

        return response()->json([
            'message' => 'Serie creada exitosamente',
            'data' => $content
        ], 201);
    }

    /**
     * Actualizar una serie (Solo Admin/Moderador o propietario)
     * PUT /api/series/{content}
     */
    public function update(Request $request, Content $content)
    {
        if ($content->type !== 'serie') {
            return response()->json([
                'message' => 'Este contenido no es una serie'
            ], 400);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string|max:1000',
            'genre_id' => 'sometimes|exists:genres,id',
            'poster_url' => 'sometimes|nullable|url',
            'backdrop_url' => 'sometimes|nullable|url',
            'release_year' => 'sometimes|nullable|integer|min:1900',
            'rating' => 'sometimes|nullable|numeric|between:0,10',
            'is_active' => 'sometimes|boolean',
        ]);

        $content->update($validated);

        return response()->json([
            'message' => 'Serie actualizada exitosamente',
            'data' => $content
        ]);
    }

    /**
     * Eliminar una serie (Solo Admin o propietario)
     * DELETE /api/series/{content}
     */
    public function destroy(Request $request, Content $content)
    {
        if ($content->type !== 'serie') {
            return response()->json([
                'message' => 'Este contenido no es una serie'
            ], 400);
        }

        $content->delete();

        return response()->json([
            'message' => 'Serie eliminada exitosamente'
        ]);
    }

    /**
     * Agregar temporada a una serie
     * POST /api/series/{content}/seasons
     */
    public function addSeason(Request $request, Content $content)
    {
        if ($content->type !== 'serie') {
            return response()->json([
                'message' => 'Este contenido no es una serie'
            ], 400);
        }

        $validated = $request->validate([
            'season_number' => 'required|integer|min:1',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'poster_url' => 'nullable|url',
        ]);

        $series = $content->series;
        
        // Verificar que no exista ya esa temporada
        $existingSeason = $series->seasons()->where('season_number', $validated['season_number'])->first();
        if ($existingSeason) {
            return response()->json([
                'message' => 'Ya existe una temporada con ese número'
            ], 422);
        }

        $validated['series_id'] = $series->id;
        $season = Season::create($validated);

        // Actualizar contador de temporadas
        $series->update(['total_seasons' => $series->seasons()->count()]);

        return response()->json([
            'message' => 'Temporada agregada exitosamente',
            'data' => $season
        ], 201);
    }

    /**
     * Actualizar temporada
     * PUT /api/seasons/{season}
     */
    public function updateSeason(Request $request, Season $season)
    {
        $validated = $request->validate([
            'season_number' => 'sometimes|integer|min:1',
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string|max:1000',
            'poster_url' => 'sometimes|nullable|url',
        ]);

        $season->update($validated);

        return response()->json([
            'message' => 'Temporada actualizada exitosamente',
            'data' => $season
        ]);
    }

    /**
     * Eliminar temporada
     * DELETE /api/seasons/{season}
     */
    public function destroySeason(Season $season)
    {
        $series = $season->series;
        $season->delete();

        // Actualizar contador de temporadas y episodios
        $series->update([
            'total_seasons' => $series->seasons()->count(),
            'total_episodes' => Episode::whereIn('season_id', $series->seasons()->pluck('id'))->count()
        ]);

        return response()->json([
            'message' => 'Temporada eliminada exitosamente'
        ]);
    }

    /**
     * Agregar episodio a una temporada
     * POST /api/seasons/{season}/episodes
     */
    public function addEpisode(Request $request, Season $season)
    {
        $validated = $request->validate([
            'episode_number' => 'required|integer|min:1',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'thumbnail_url' => 'nullable|url',
            'duration' => 'nullable|integer|min:1',
            // Subtítulo opcional al crear el episodio (multipart/form-data)
            'subtitle' => 'nullable|file|extensions:srt,vtt|max:2048',
            'subtitle_language' => 'required_with:subtitle|nullable|string|max:10',
        ]);
        $subtitleFile = $validated['subtitle'] ?? null;
        $subtitleLanguage = $validated['subtitle_language'] ?? null;
        unset($validated['subtitle'], $validated['subtitle_language']);

        // Verificar que no exista ya ese episodio
        $existingEpisode = $season->episodes()->where('episode_number', $validated['episode_number'])->first();
        if ($existingEpisode) {
            return response()->json([
                'message' => 'Ya existe un episodio con ese número en esta temporada'
            ], 422);
        }

        $validated['season_id'] = $season->id;
        $validated['views_count'] = 0;
        
        $episode = Episode::create($validated);

        if ($subtitleFile) {
            $format = strtolower($subtitleFile->getClientOriginalExtension());
            $path = $subtitleFile->storeAs('subtitles/episode_'.$episode->id, Str::random(40).'.'.$format, 'public');

            Subtitle::create([
                'episode_id' => $episode->id,
                'language' => $subtitleLanguage,
                'file_path' => $path,
                'format' => $format,
                'is_default' => true,
            ]);
        }

        // Actualizar contador de episodios en la serie
        $series = $season->series;
        $series->update(['total_episodes' => Episode::whereIn('season_id', $series->seasons()->pluck('id'))->count()]);

        return response()->json([
            'message' => 'Episodio agregado exitosamente',
            'data' => $episode
        ], 201);
    }

    /**
     * Actualizar episodio
     * PUT /api/episodes/{episode}
     */
    public function updateEpisode(Request $request, Episode $episode)
    {
        $validated = $request->validate([
            'episode_number' => 'sometimes|integer|min:1',
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string|max:1000',
            'thumbnail_url' => 'sometimes|nullable|url',
            'duration' => 'sometimes|nullable|integer|min:1',
        ]);

        $episode->update($validated);

        return response()->json([
            'message' => 'Episodio actualizado exitosamente',
            'data' => $episode
        ]);
    }

    /**
     * Eliminar episodio
     * DELETE /api/episodes/{episode}
     */
    public function destroyEpisode(Episode $episode)
    {
        $season = $episode->season;
        $episode->delete();

        // Actualizar contador de episodios
        $series = $season->series;
        $series->update(['total_episodes' => Episode::whereIn('season_id', $series->seasons()->pluck('id'))->count()]);

        return response()->json([
            'message' => 'Episodio eliminado exitosamente'
        ]);
    }
}
