<?php

namespace App\Http\Controllers;

use App\Casts\StorageUrl;
use App\Http\Controllers\Concerns\BuildsStatsTimeline;
use App\Models\PlaybackSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PlaybackStatsController extends Controller
{
    use BuildsStatsTimeline;

    private const CONTENT_TYPES = ['movie', 'serie', 'album', 'music'];

    /**
     * Resumen de reproducciones para el dashboard del panel (Solo Admin)
     * GET /api/playback-stats?from=YYYY-MM-DD&to=YYYY-MM-DD&type=movie
     * GET /api/playback-stats?year=2026 (agrupado por mes)
     */
    public function index(Request $request)
    {
        [$from, $to] = $this->resolveRange($request, $this->typeRule());
        $group = $this->resolveGroup($request, $from, $to);
        $base = fn () => $this->baseQuery($request, $from, $to);

        $summary = $base()
            ->selectRaw('COUNT(*) as plays')
            ->selectRaw('COUNT(DISTINCT playback_sessions.user_id) as unique_viewers')
            ->selectRaw('COALESCE(SUM(seconds_watched), 0) as seconds_watched')
            ->selectRaw('COALESCE(SUM(CASE WHEN completed THEN 1 ELSE 0 END), 0) as completed')
            ->toBase()
            ->first();

        $periodRows = $base()
            ->selectRaw($this->periodExpression('started_at', $group) . ' as period')
            ->selectRaw('COUNT(*) as plays, COALESCE(SUM(seconds_watched), 0) as seconds_watched')
            ->groupBy('period')
            ->toBase()
            ->get()
            ->keyBy('period');

        $timeline = $this->fillTimeline($periodRows, $from, $to, $group, fn ($row) => [
            'plays' => (int) ($row->plays ?? 0),
            'seconds_watched' => (int) ($row->seconds_watched ?? 0),
        ]);

        $byType = $base()
            ->selectRaw('contents.type as type, COUNT(*) as plays')
            ->groupBy('contents.type')
            ->orderByDesc('plays')
            ->toBase()
            ->get()
            ->map(fn ($row) => ['type' => $row->type, 'plays' => (int) $row->plays]);

        $topContent = $base()
            ->select('contents.id', 'contents.title', 'contents.type', 'contents.poster_url')
            ->selectRaw('COUNT(*) as plays')
            ->selectRaw('COUNT(DISTINCT playback_sessions.user_id) as unique_viewers')
            ->selectRaw('COALESCE(SUM(seconds_watched), 0) as seconds_watched')
            ->groupBy('contents.id', 'contents.title', 'contents.type', 'contents.poster_url')
            ->orderByDesc('plays')
            ->limit($this->contentLimit($request))
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'title' => $row->title,
                'type' => $row->type,
                // toBase() salta el cast del modelo: la BD guarda la ruta
                'poster_url' => StorageUrl::toUrl($row->poster_url),
                'plays' => (int) $row->plays,
                'unique_viewers' => (int) $row->unique_viewers,
                'seconds_watched' => (int) $row->seconds_watched,
            ]);

        $topUsers = $base()
            ->join('users', 'users.id', '=', 'playback_sessions.user_id')
            ->select('users.id', 'users.name', 'users.email')
            ->selectRaw('COUNT(*) as plays')
            ->selectRaw('COALESCE(SUM(seconds_watched), 0) as seconds_watched')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('plays')
            ->limit(10)
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'email' => $row->email,
                'plays' => (int) $row->plays,
                'seconds_watched' => (int) $row->seconds_watched,
            ]);

        $plays = (int) $summary->plays;

        return response()->json([
            'message' => 'Estadísticas obtenidas exitosamente',
            'data' => [
                'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
                'group' => $group,
                'summary' => [
                    'plays' => $plays,
                    'unique_viewers' => (int) $summary->unique_viewers,
                    'seconds_watched' => (int) $summary->seconds_watched,
                    'completed' => (int) $summary->completed,
                    'completion_rate' => $plays > 0 ? round($summary->completed / $plays * 100, 1) : 0,
                ],
                'timeline' => $timeline,
                'by_type' => $byType,
                'top_content' => $topContent,
                'top_users' => $topUsers,
            ],
        ]);
    }

    /**
     * Listado de reproducciones individuales (Solo Admin)
     * GET /api/playback-stats/sessions?from&to|year&type&user_id&content_id
     */
    public function sessions(Request $request)
    {
        [$from, $to] = $this->resolveRange($request, $this->typeRule());

        $query = PlaybackSession::with([
            'user:id,name,email',
            'content:id,title,type',
            'episode:id,season_id,episode_number,title',
            'song:id,title,artist',
        ])
            ->whereBetween('started_at', [$from, $to])
            ->orderByDesc('started_at');

        if ($request->filled('type')) {
            $query->whereHas('content', fn (Builder $q) => $q->withTrashed()->where('type', $request->input('type')));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        if ($request->filled('content_id')) {
            $query->where('content_id', $request->input('content_id'));
        }

        return response()->json([
            'message' => 'Reproducciones obtenidas exitosamente',
            'data' => $query->paginate($request->input('per_page', 20)),
        ]);
    }

    private function typeRule(): array
    {
        return ['type' => 'nullable|in:' . implode(',', self::CONTENT_TYPES)];
    }

    private function baseQuery(Request $request, Carbon $from, Carbon $to): Builder
    {
        $query = PlaybackSession::query()
            ->join('contents', 'contents.id', '=', 'playback_sessions.content_id')
            ->whereBetween('playback_sessions.started_at', [$from, $to]);

        if ($request->filled('type')) {
            $query->where('contents.type', $request->input('type'));
        }

        return $query;
    }
}
