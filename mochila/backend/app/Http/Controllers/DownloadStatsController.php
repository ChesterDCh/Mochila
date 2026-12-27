<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsStatsTimeline;
use App\Models\ContentDownload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DownloadStatsController extends Controller
{
    use BuildsStatsTimeline;

    private const CONTENT_TYPES = ['movie', 'serie', 'album', 'music', 'document', 'archive'];

    /**
     * Descargas para el dashboard del panel (Solo Admin)
     * GET /api/download-stats?from=YYYY-MM-DD&to=YYYY-MM-DD&type=movie
     * GET /api/download-stats?year=2026 (agrupado por mes)
     */
    public function index(Request $request)
    {
        [$from, $to] = $this->resolveRange($request, $this->typeRule());
        $group = $this->resolveGroup($request, $from, $to);
        $base = fn () => $this->baseQuery($request, $from, $to);

        $summary = $base()
            ->selectRaw('COUNT(*) as downloads')
            ->selectRaw('COUNT(DISTINCT content_downloads.user_id) as unique_users')
            ->selectRaw('COUNT(DISTINCT content_downloads.content_id) as unique_contents')
            ->selectRaw('COALESCE(SUM(content_downloads.file_size), 0) as bytes')
            ->toBase()
            ->first();

        $periodRows = $base()
            ->selectRaw($this->periodExpression('downloaded_at', $group).' as period, COUNT(*) as downloads')
            ->groupBy('period')
            ->toBase()
            ->get()
            ->keyBy('period');

        $timeline = $this->fillTimeline($periodRows, $from, $to, $group, fn ($row) => [
            'downloads' => (int) ($row->downloads ?? 0),
        ]);

        $topContent = $base()
            ->select('contents.id', 'contents.title', 'contents.type')
            ->selectRaw('COUNT(*) as downloads')
            ->selectRaw('COUNT(DISTINCT content_downloads.user_id) as unique_users')
            ->selectRaw('COALESCE(SUM(content_downloads.file_size), 0) as bytes')
            ->groupBy('contents.id', 'contents.title', 'contents.type')
            ->orderByDesc('downloads')
            ->limit($this->contentLimit($request))
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'title' => $row->title,
                'type' => $row->type,
                'downloads' => (int) $row->downloads,
                'unique_users' => (int) $row->unique_users,
                'bytes' => (int) $row->bytes,
            ]);

        // Separa, p. ej., los documentos y compactados de los videos y la música
        $byType = $base()
            ->selectRaw('contents.type as type, COUNT(*) as downloads')
            ->selectRaw('COALESCE(SUM(content_downloads.file_size), 0) as bytes')
            ->groupBy('contents.type')
            ->orderByDesc('downloads')
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'type' => $row->type,
                'downloads' => (int) $row->downloads,
                'bytes' => (int) $row->bytes,
            ]);

        // Por género principal del contenido (contents.genre_id), así la suma
        // coincide con el total de descargas
        $byGenre = $base()
            ->leftJoin('genres', 'genres.id', '=', 'contents.genre_id')
            ->selectRaw('genres.id as id, genres.name as name, COUNT(*) as downloads')
            ->groupBy('genres.id', 'genres.name')
            ->orderByDesc('downloads')
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name ?? 'Sin género',
                'downloads' => (int) $row->downloads,
            ]);

        // Un contenido puede estar en varias colecciones: la descarga suma en cada una
        $byCollection = $base()
            ->join('collection_contents', 'collection_contents.content_id', '=', 'content_downloads.content_id')
            ->join('collections', 'collections.id', '=', 'collection_contents.collection_id')
            ->select('collections.id', 'collections.name', 'collections.slug')
            ->selectRaw('COUNT(*) as downloads')
            ->selectRaw('COUNT(DISTINCT content_downloads.user_id) as unique_users')
            ->groupBy('collections.id', 'collections.name', 'collections.slug')
            ->orderByDesc('downloads')
            ->limit(10)
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'slug' => $row->slug,
                'downloads' => (int) $row->downloads,
                'unique_users' => (int) $row->unique_users,
            ]);

        $topUsers = $base()
            ->join('users', 'users.id', '=', 'content_downloads.user_id')
            ->select('users.id', 'users.name', 'users.email')
            ->selectRaw('COUNT(*) as downloads')
            ->selectRaw('COALESCE(SUM(content_downloads.file_size), 0) as bytes')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('downloads')
            ->limit(10)
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'email' => $row->email,
                'downloads' => (int) $row->downloads,
                'bytes' => (int) $row->bytes,
            ]);

        return response()->json([
            'message' => 'Estadísticas de descargas obtenidas exitosamente',
            'data' => [
                'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
                'group' => $group,
                'summary' => [
                    'downloads' => (int) $summary->downloads,
                    'unique_users' => (int) $summary->unique_users,
                    'unique_contents' => (int) $summary->unique_contents,
                    'bytes' => (int) $summary->bytes,
                ],
                'timeline' => $timeline,
                'top_content' => $topContent,
                'by_type' => $byType,
                'by_genre' => $byGenre,
                'by_collection' => $byCollection,
                'top_users' => $topUsers,
            ],
        ]);
    }

    /**
     * Listado de descargas individuales (Solo Admin)
     * GET /api/download-stats/downloads?from&to|year&type&user_id&content_id
     */
    public function downloads(Request $request)
    {
        [$from, $to] = $this->resolveRange($request, $this->typeRule());

        $query = ContentDownload::with(['user:id,name,email', 'content:id,title,type'])
            ->whereBetween('downloaded_at', [$from, $to])
            ->orderByDesc('downloaded_at');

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
            'message' => 'Descargas obtenidas exitosamente',
            'data' => $query->paginate($request->input('per_page', 20)),
        ]);
    }

    private function typeRule(): array
    {
        return ['type' => 'nullable|in:'.implode(',', self::CONTENT_TYPES)];
    }

    private function baseQuery(Request $request, Carbon $from, Carbon $to): Builder
    {
        $query = ContentDownload::query()
            ->join('contents', 'contents.id', '=', 'content_downloads.content_id')
            ->whereBetween('content_downloads.downloaded_at', [$from, $to]);

        if ($request->filled('type')) {
            $query->where('contents.type', $request->input('type'));
        }

        return $query;
    }
}
