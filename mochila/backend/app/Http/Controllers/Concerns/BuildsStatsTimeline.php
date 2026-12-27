<?php

namespace App\Http\Controllers\Concerns;

use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rango de fechas y agrupación temporal compartidos por las estadísticas del
 * dashboard (reproducciones, visitas a colecciones).
 *
 * Parámetros aceptados: from/to (YYYY-MM-DD) o year (año completo), y group
 * (day|month) y content_limit (filas del ranking por contenido; por defecto 10,
 * el informe PDF pide el listado completo). Sin group, se agrupa por mes cuando se pide un año o un rango
 * de más de 92 días, y por día en el resto de casos.
 */
trait BuildsStatsTimeline
{
    private const MAX_DAILY_RANGE_DAYS = 92;

    private const DEFAULT_CONTENT_LIMIT = 10;

    /**
     * Rango inclusivo; por defecto, los últimos 30 días.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolveRange(Request $request, array $extraRules = []): array
    {
        $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'year' => 'nullable|integer|min:2000|max:2100',
            'group' => 'nullable|in:day,month',
            'content_limit' => 'nullable|integer|min:1|max:1000',
            ...$extraRules,
        ]);

        if ($request->filled('year')) {
            $year = (int) $request->input('year');

            return [
                Carbon::create($year)->startOfYear(),
                Carbon::create($year)->endOfYear(),
            ];
        }

        $to = $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : now()->endOfDay();
        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : $to->copy()->subDays(29)->startOfDay();

        return [$from, $to];
    }

    protected function contentLimit(Request $request): int
    {
        return (int) $request->input('content_limit', self::DEFAULT_CONTENT_LIMIT);
    }

    protected function resolveGroup(Request $request, Carbon $from, Carbon $to): string
    {
        if ($request->filled('group')) {
            return $request->input('group');
        }

        if ($request->filled('year') || $from->diffInDays($to) > self::MAX_DAILY_RANGE_DAYS) {
            return 'month';
        }

        return 'day';
    }

    /**
     * Expresión SQL que agrupa una columna de fecha en 'YYYY-MM-DD' o 'YYYY-MM'.
     */
    protected function periodExpression(string $column, string $group): string
    {
        if ($group === 'day') {
            return "DATE({$column})";
        }

        return DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    /**
     * Rellena los periodos sin datos para que la gráfica no salte fechas.
     * $rows debe venir indexado por periodo; $map recibe la fila (o null).
     */
    protected function fillTimeline(Collection $rows, Carbon $from, Carbon $to, string $group, callable $map): Collection
    {
        $period = $group === 'day'
            ? CarbonPeriod::create($from->copy()->startOfDay(), '1 day', $to->copy()->startOfDay())
            : CarbonPeriod::create($from->copy()->startOfMonth(), '1 month', $to->copy()->startOfMonth());

        return collect($period)
            ->map(function (Carbon $date) use ($rows, $group, $map) {
                $key = $group === 'day' ? $date->toDateString() : $date->format('Y-m');

                return ['period' => $key, ...$map($rows->get($key))];
            })
            ->values();
    }
}
