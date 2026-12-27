<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsStatsTimeline;
use App\Models\RadioListenerSample;
use App\Services\RadioService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Audiencia de la radio para el dashboard del panel, a partir de las muestras
 * por minuto de `radio:sample`. "Tiempo escuchado" = oyentes × minutos.
 */
class RadioStatsController extends Controller
{
    use BuildsStatsTimeline;

    public function __construct(private RadioService $radio) {}

    /**
     * GET /api/radio-stats?from=YYYY-MM-DD&to=YYYY-MM-DD
     * GET /api/radio-stats?year=2026 (agrupado por mes)
     */
    public function index(Request $request)
    {
        [$from, $to] = $this->resolveRange($request);
        $group = $this->resolveGroup($request, $from, $to);
        $base = fn () => $this->baseQuery($from, $to);
        $interval = RadioListenerSample::INTERVAL_SECONDS;

        $summary = $base()
            ->selectRaw('COUNT(*) as samples')
            ->selectRaw('COALESCE(SUM(listeners), 0) as listener_samples')
            ->selectRaw('COALESCE(MAX(listeners), 0) as peak_listeners')
            ->selectRaw('COALESCE(AVG(listeners), 0) as avg_listeners')
            ->toBase()
            ->first();

        $periodRows = $base()
            ->selectRaw($this->periodExpression('sampled_at', $group).' as period')
            ->selectRaw('COALESCE(SUM(listeners), 0) as listener_samples, COALESCE(MAX(listeners), 0) as peak_listeners')
            ->groupBy('period')
            ->toBase()
            ->get()
            ->keyBy('period');

        $timeline = $this->fillTimeline($periodRows, $from, $to, $group, fn ($row) => [
            'listening_seconds' => (int) ($row->listener_samples ?? 0) * $interval,
            'peak_listeners' => (int) ($row->peak_listeners ?? 0),
        ]);

        // Media de oyentes por hora del día: cuándo se escucha más la radio
        $hourRows = $base()
            ->selectRaw($this->hourExpression().' as hour, AVG(listeners) as avg_listeners')
            ->groupBy('hour')
            ->toBase()
            ->get()
            ->keyBy(fn ($row) => (int) $row->hour);

        $byHour = collect(range(0, 23))->map(fn (int $hour) => [
            'hour' => $hour,
            'avg_listeners' => round((float) ($hourRows->get($hour)->avg_listeners ?? 0), 1),
        ]);

        $topTracks = $base()
            ->whereNotNull('title')
            ->where('listeners', '>', 0)
            ->select('title')
            ->selectRaw('SUM(listeners) as listener_samples, MAX(listeners) as peak_listeners')
            ->groupBy('title')
            ->orderByDesc('listener_samples')
            ->limit($this->contentLimit($request))
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'title' => $row->title,
                'listening_seconds' => (int) $row->listener_samples * $interval,
                'peak_listeners' => (int) $row->peak_listeners,
            ]);

        $live = $this->radio->status();

        return response()->json([
            'message' => 'Estadísticas de la radio obtenidas exitosamente',
            'data' => [
                'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
                'group' => $group,
                'summary' => [
                    'live' => $live['live'],
                    'current_listeners' => $live['live'] ? (int) $live['listeners'] : null,
                    'peak_listeners' => (int) $summary->peak_listeners,
                    'avg_listeners' => round((float) $summary->avg_listeners, 1),
                    'listening_seconds' => (int) $summary->listener_samples * $interval,
                    'on_air_seconds' => (int) $summary->samples * $interval,
                ],
                'timeline' => $timeline,
                'by_hour' => $byHour,
                'top_tracks' => $topTracks,
            ],
        ]);
    }

    private function baseQuery(Carbon $from, Carbon $to): Builder
    {
        return RadioListenerSample::query()->whereBetween('sampled_at', [$from, $to]);
    }

    private function hourExpression(): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', sampled_at) AS INTEGER)"
            : 'HOUR(sampled_at)';
    }
}
