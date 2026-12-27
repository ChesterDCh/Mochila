<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsStatsTimeline;
use App\Models\CollectionVisit;
use Illuminate\Http\Request;

class CollectionStatsController extends Controller
{
    use BuildsStatsTimeline;

    /**
     * Visitas a colecciones para el dashboard del panel (Solo Admin)
     * GET /api/collection-stats?from=YYYY-MM-DD&to=YYYY-MM-DD
     * GET /api/collection-stats?year=2026 (agrupado por mes)
     */
    public function index(Request $request)
    {
        [$from, $to] = $this->resolveRange($request);
        $group = $this->resolveGroup($request, $from, $to);

        $base = fn () => CollectionVisit::query()->whereBetween('collection_visits.visited_at', [$from, $to]);

        $summary = $base()
            ->selectRaw('COUNT(*) as visits, COUNT(DISTINCT visitor_hash) as unique_visitors')
            ->toBase()
            ->first();

        $periodRows = $base()
            ->selectRaw($this->periodExpression('visited_at', $group) . ' as period, COUNT(*) as visits')
            ->groupBy('period')
            ->toBase()
            ->get()
            ->keyBy('period');

        $timeline = $this->fillTimeline($periodRows, $from, $to, $group, fn ($row) => [
            'visits' => (int) ($row->visits ?? 0),
        ]);

        $topCollections = $base()
            ->join('collections', 'collections.id', '=', 'collection_visits.collection_id')
            ->select('collections.id', 'collections.name', 'collections.slug', 'collections.views_count')
            ->selectRaw('COUNT(*) as visits, COUNT(DISTINCT visitor_hash) as unique_visitors')
            ->groupBy('collections.id', 'collections.name', 'collections.slug', 'collections.views_count')
            ->orderByDesc('visits')
            ->limit(10)
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'slug' => $row->slug,
                'visits' => (int) $row->visits,
                'unique_visitors' => (int) $row->unique_visitors,
                'total_visits' => (int) $row->views_count,
            ]);

        return response()->json([
            'message' => 'Estadísticas de colecciones obtenidas exitosamente',
            'data' => [
                'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
                'group' => $group,
                'summary' => [
                    'visits' => (int) $summary->visits,
                    'unique_visitors' => (int) $summary->unique_visitors,
                ],
                'timeline' => $timeline,
                'top_collections' => $topCollections,
            ],
        ]);
    }
}
