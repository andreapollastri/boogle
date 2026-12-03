<?php

namespace App\Console\Commands;

use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Models\UptimeCheck;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daily: what is older than the retention of config/boogle.php goes — exceptions (24 months),
 * outages (30 days) and uptime checks (45 days) by default.
 */
class PruneOldExceptions extends Command
{
    protected $signature = 'exceptions:prune-old';

    protected $description = 'Delete exceptions, outages and uptime checks older than the retention';

    public function handle(): int
    {
        $exceptions = $this->prune(
            ExceptionRecord::query()->where('created_at', '<', now()->subMonths(max(1, (int) config('boogle.retention.exceptions_months', 24))))
        );

        $outages = $this->prune(
            ExceptionRecord::query()
                ->where('exception', 'ProjectOfflineException')
                ->where('created_at', '<', now()->subDays(max(1, (int) config('boogle.retention.outages_days', 30))))
        );

        $checks = UptimeCheck::query()
            ->where('checked_at', '<', now()->subDays(max(1, (int) config('boogle.retention.uptime_days', 45))))
            ->delete();

        $this->info("Deleted {$exceptions} old exceptions, {$outages} old outages and {$checks} uptime checks.");

        return self::SUCCESS;
    }

    /**
     * Delete the matching exceptions and keep every project's counters right.
     *
     * @param  Builder<ExceptionRecord>  $query
     */
    private function prune(Builder $query): int
    {
        $byProject = (clone $query)
            ->selectRaw('project_id, COUNT(*) as c')
            ->groupBy('project_id')
            ->pluck('c', 'project_id');

        $deleted = $query->delete();

        foreach ($byProject as $projectId => $count) {
            Project::decrementTotalExceptionsBy((string) $projectId, (int) $count);
            Project::syncLastErrorAtFromExceptions((string) $projectId);
        }

        return (int) $deleted;
    }
}
