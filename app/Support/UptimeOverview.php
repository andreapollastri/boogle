<?php

namespace App\Support;

use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Models\UptimeCheck;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * The uptime of a project: 30 days of daily bars, 3 hours of response times in 5-minute
 * buckets, incidents and the current state.
 */
final class UptimeOverview
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Project $project): array
    {
        $today = CarbonImmutable::today();
        $from = $today->subDays(29)->startOfDay();

        $totals = UptimeCheck::query()
            ->where('project_id', $project->id)
            ->where('checked_at', '>=', $from)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successful, AVG(CASE WHEN success = 1 THEN response_time_ms END) as avg_ms')
            ->first();

        $total = (int) ($totals->total ?? 0);
        $successful = (int) ($totals->successful ?? 0);

        $from3h = CarbonImmutable::now()->subHours(3)->startOfMinute();
        $recent = UptimeCheck::query()
            ->where('project_id', $project->id)
            ->where('checked_at', '>=', $from3h)
            ->get(['checked_at', 'success', 'response_time_ms', 'http_status']);

        // 36 buckets × 5 minutes = 3 hours.
        $buckets = collect(range(0, 35))->map(function (int $i) use ($from3h, $recent): array {
            $start = $from3h->addMinutes($i * 5);
            $end = $start->addMinutes(5);
            $in = $recent->filter(fn ($c) => $c->checked_at >= $start && $c->checked_at < $end);
            $ok = $in->where('success', true);

            return [
                'at' => $start->toIso8601String(),
                'checks' => $in->count(),
                'failed' => $in->count() - $ok->count(),
                'avg_ms' => $ok->isNotEmpty() ? (int) round($ok->avg('response_time_ms')) : null,
            ];
        })->all();

        $daily = UptimeCheck::query()
            ->where('project_id', $project->id)
            ->where('checked_at', '>=', $from)
            ->selectRaw('DATE(checked_at) as day, COUNT(*) as total, SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successes, AVG(CASE WHEN success = 1 THEN response_time_ms END) as avg_ms')
            ->groupByRaw('DATE(checked_at)')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->day)->toDateString());

        $days = collect(range(0, 29))->map(function (int $offset) use ($from, $daily): array {
            $day = $from->addDays($offset)->toDateString();
            $row = $daily->get($day);
            $checks = (int) ($row?->total ?? 0);
            $ok = (int) ($row?->successes ?? 0);

            return [
                'date' => $day,
                'checks' => $checks,
                'uptime' => $checks > 0 ? round(100 * $ok / $checks, 2) : null,
                'avg_ms' => $row?->avg_ms !== null ? (int) round((float) $row->avg_ms) : null,
            ];
        })->all();

        $outages = ExceptionRecord::query()
            ->where('project_id', $project->id)
            ->where('exception', 'ProjectOfflineException');

        $current = (clone $outages)
            ->whereIn('status', [ExceptionRecord::STATUS_OPEN, ExceptionRecord::STATUS_READ, ExceptionRecord::STATUS_FIXED])
            ->latest('created_at')
            ->first(['id', 'created_at', 'issue_prefix', 'issue_number']);

        $last = $recent->sortByDesc('checked_at')->first();

        return [
            'enabled' => (bool) $project->uptime_enabled,
            'status' => ! $project->uptime_enabled ? 'disabled' : ($current ? 'offline' : 'online'),
            'ping_url' => $project->uptime_url ?: $project->url,
            'uptime_30d' => $total > 0 ? round(100 * $successful / $total, 2) : null,
            'avg_ms_30d' => $totals?->avg_ms !== null ? (int) round((float) $totals->avg_ms) : null,
            'incidents_30d' => (clone $outages)->where('created_at', '>=', now()->subDays(30))->count(),
            'last_outage_at' => (clone $outages)->latest('created_at')->value('created_at')?->toIso8601String(),
            'current_outage' => $current ? ['id' => $current->id, 'issue_code' => $current->issue_code, 'since' => $current->created_at->toIso8601String()] : null,
            'last_check' => $last ? [
                'at' => $last->checked_at->toIso8601String(),
                'success' => (bool) $last->success,
                'ms' => $last->response_time_ms,
                'status' => $last->http_status,
            ] : null,
            'days' => $days,
            'buckets' => $buckets,
        ];
    }
}
