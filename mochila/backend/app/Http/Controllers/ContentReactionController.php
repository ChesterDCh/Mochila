<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ContentReaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "Me gusta" / "No me gusta" por video, como en YouTube: en películas y
 * canciones el video es el contenido; en series, cada episodio tiene sus
 * propias reacciones (se indica con episode_id).
 */
class ContentReactionController extends Controller
{
    /**
     * Contadores de "Me gusta" / "No me gusta" y mi reacción (Público)
     * GET /api/content/{content}/reactions?episode_id={id}
     */
    public function show(Request $request, Content $content)
    {
        $episodeId = $this->validateEpisode($request, $content);

        // Ruta pública: el usuario solo existe si el visitante manda su token
        return response()->json([
            'message' => 'Reacciones obtenidas exitosamente',
            'data' => $this->summary($content, $episodeId, $request->user('sanctum')),
        ]);
    }

    /**
     * Marcar "Me gusta" / "No me gusta", o quitar la reacción con "none"
     * POST /api/content/{content}/reactions
     */
    public function store(Request $request, Content $content)
    {
        $validated = $request->validate([
            'type' => 'required|in:like,dislike,none',
        ]);
        $episodeId = $this->validateEpisode($request, $content);

        $user = $request->user();

        if ($validated['type'] === 'none') {
            $this->reactions($content, $episodeId)->where('user_id', $user->id)->delete();
        } else {
            ContentReaction::updateOrCreate(
                ['user_id' => $user->id, 'content_id' => $content->id, 'episode_key' => $episodeId ?? 0],
                ['episode_id' => $episodeId, 'type' => $validated['type']]
            );
        }

        return response()->json([
            'message' => 'Reacción registrada exitosamente',
            'data' => $this->summary($content, $episodeId, $user),
        ]);
    }

    /** El episodio (opcional) debe pertenecer a la serie de este contenido */
    private function validateEpisode(Request $request, Content $content): ?int
    {
        $validated = $request->validate([
            'episode_id' => [
                'nullable',
                'integer',
                Rule::exists('episodes', 'id')->where(
                    fn ($q) => $q->whereIn(
                        'season_id',
                        fn ($sub) => $sub->select('seasons.id')
                            ->from('seasons')
                            ->join('series', 'series.id', '=', 'seasons.series_id')
                            ->where('series.content_id', $content->id)
                    )
                ),
            ],
        ], [
            'episode_id.exists' => 'El episodio no pertenece a este contenido',
        ]);

        return isset($validated['episode_id']) ? (int) $validated['episode_id'] : null;
    }

    private function reactions(Content $content, ?int $episodeId)
    {
        return $content->reactions()->where('episode_id', $episodeId);
    }

    private function summary(Content $content, ?int $episodeId, ?User $user): array
    {
        $counts = $this->reactions($content, $episodeId)
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return [
            'likes' => (int) ($counts['like'] ?? 0),
            'dislikes' => (int) ($counts['dislike'] ?? 0),
            'my_reaction' => $user
                ? $this->reactions($content, $episodeId)->where('user_id', $user->id)->value('type')
                : null,
        ];
    }
}
