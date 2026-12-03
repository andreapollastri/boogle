<?php

namespace App\Support;

use App\Models\ExceptionRecord;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Exceptions per day, for the charts of the dashboard and of the projects. Days are UTC days;
 * the browser labels them.
 */
final class Activity
{
    /**
     * Every project together: totals and outages per day, oldest day first.
     *
     * @param  Builder|QueryBuilder|list<string>  $projectIds
     * @return list<array{date: string, total: int, outages: int}>
     */
    public static function daily(Builder|QueryBuilder|array $projectIds, int $days): array
    {
        $from = CarbonImmutable::today()->subDays($days - 1);

        $rows = ExceptionRecord::query()
            ->whereIn('project_id', $projectIds)
            ->where('created_at', '>=', $from)
            ->selectRaw("DATE(created_at) as day, COUNT(*) as total, SUM(CASE WHEN exception = 'ProjectOfflineException' THEN 1 ELSE 0 END) as outages")
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy(fn ($row) => Carbon::parse($row->day)->toDateString());

        return collect(range(0, $days - 1))
            ->map(function (int $offset) use ($from, $rows): array {
                $day = $from->addDays($offset)->toDateString();
                $row = $rows->get($day);

                return [
                    'date' => $day,
                    'total' => (int) ($row?->total ?? 0),
                    'outages' => (int) ($row?->outages ?? 0),
                ];
            })
            ->all();
    }

    /**
     * One series per project: exceptions per day, oldest day first.
     *
     * @param  list<string>  $projectIds
     * @return array<string, list<int>>
     */
    public static function perProject(array $projectIds, int $days): array
    {
        if ($projectIds === []) {
            return [];
        }

        $from = CarbonImmutable::today()->subDays($days - 1);

        $rows = ExceptionRecord::query()
            ->whereIn('project_id', $projectIds)
            ->where('created_at', '>=', $from)
            ->selectRaw('project_id, DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('project_id')
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->groupBy('project_id');

        $series = [];
        foreach ($projectIds as $projectId) {
            $byDay = ($rows->get($projectId) ?? collect())
                ->keyBy(fn ($row) => Carbon::parse($row->day)->toDateString());

            $series[$projectId] = collect(range(0, $days - 1))
                ->map(fn (int $offset): int => (int) ($byDay->get($from->addDays($offset)->toDateString())?->total ?? 0))
                ->all();
        }

        return $series;
    }
}
