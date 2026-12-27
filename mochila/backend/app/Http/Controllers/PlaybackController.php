<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Episode;
use App\Models\PlaybackSession;
use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PlaybackController extends Controller
{
    // Margen (en segundos) sobre el tiempo transcurrido desde el inicio de la
    // sesión: el cliente no puede reportar más tiempo visto que el que ha pasado.
    private const ELAPSED_TOLERANCE = 30;

    /**
     * Registrar el inicio de una reproducción
     * POST /api/playback/start
     */
    public function start(Request $request)
    {
        $validated = $request->validate([
            'content_id' => 'required|integer|exists:contents,id',
            'episode_id' => 'nullable|integer|exists:episodes,id',
            'song_id' => 'nullable|integer|exists:songs,id',
        ]);

        $content = Content::findOrFail($validated['content_id']);
        $episode = isset($validated['episode_id']) ? Episode::with('season.series')->find($validated['episode_id']) : null;
        $song = isset($validated['song_id']) ? Song::find($validated['song_id']) : null;

        if ($episode && $episode->season?->series?->content_id !== $content->id) {
            throw ValidationException::withMessages(['episode_id' => 'El episodio no pertenece a este contenido.']);
        }

        if ($song && $song->content_id !== $content->id) {
            throw ValidationException::withMessages(['song_id' => 'La canción no pertenece a este contenido.']);
        }

        $session = PlaybackSession::create([
            'user_id' => $request->user()->id,
            'content_id' => $content->id,
            'episode_id' => $episode?->id,
            'song_id' => $song?->id,
            'started_at' => now(),
        ]);

        $content->increment('views_count');
        $episode?->increment('views_count');
        $song?->increment('views_count');

        return response()->json([
            'message' => 'Reproducción registrada exitosamente',
            'data' => $session,
        ], 201);
    }

    /**
     * Historial del usuario ("Seguir viendo"): la última reproducción de cada contenido
     * GET /api/users/me/watch-history
     */
    public function history(Request $request)
    {
        $history = PlaybackSession::where('user_id', $request->user()->id)
            // content() incluye eliminados (para las estadísticas); aquí no
            ->whereHas('content', fn ($q) => $q->where('is_active', true)->whereNull('deleted_at'))
            ->with(['content.genre:id,name,slug', 'episode'])
            ->latest('updated_at')
            ->limit(200)
            ->get()
            ->unique('content_id')
            ->take(20)
            ->map(fn (PlaybackSession $session) => [
                'content_id' => $session->content_id,
                'content' => $session->content,
                'episode_id' => $session->episode_id,
                'episode' => $session->episode,
                'last_position' => $session->last_position,
                'duration_watched' => $session->seconds_watched,
                'completed' => $session->completed,
                'watched_at' => $session->updated_at,
            ])
            ->values();

        return response()->json([
            'message' => 'Historial obtenido exitosamente',
            'data' => $history,
        ]);
    }

    /**
     * Actualizar el progreso de una reproducción propia
     * PUT /api/playback/{playbackSession}
     */
    public function progress(Request $request, PlaybackSession $playbackSession)
    {
        if ($playbackSession->user_id !== $request->user()->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'seconds_watched' => 'required|integer|min:0',
            'position' => 'required|integer|min:0',
            'completed' => 'sometimes|boolean',
        ]);

        $elapsed = (int) $playbackSession->started_at->diffInSeconds(now(), true) + self::ELAPSED_TOLERANCE;
        $seconds = min($validated['seconds_watched'], $elapsed);

        $playbackSession->update([
            // El contador solo avanza: un reporte tardío o duplicado no lo reduce
            'seconds_watched' => max($playbackSession->seconds_watched, $seconds),
            'last_position' => $validated['position'],
            'completed' => $playbackSession->completed || ($validated['completed'] ?? false),
        ]);

        return response()->json([
            'message' => 'Progreso actualizado exitosamente',
            'data' => $playbackSession,
        ]);
    }
}
