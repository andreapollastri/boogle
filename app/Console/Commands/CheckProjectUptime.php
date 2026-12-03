<?php

namespace App\Console\Commands;

use App\Models\ExceptionRecord;
use App\Models\ExceptionStatusEvent;
use App\Models\Project;
use App\Models\UptimeCheck;
use App\Notifications\ProjectOfflineAlert;
use App\Notifications\ProjectOnlineAlert;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Every minute: one request to each monitored project, `boogle.uptime.concurrency` at a time.
 * A failure is confirmed by a second request before it opens an outage (#OUT…); the first
 * successful check after an outage closes it.
 */
class CheckProjectUptime extends Command
{
    protected $signature = 'projects:check-uptime';

    protected $description = 'Check project URLs uptime and open or close outages';

    public function handle(): int
    {
        $concurrency = max(1, (int) config('boogle.uptime.concurrency', 10));

        Project::query()
            ->where('uptime_enabled', true)
            ->with(['users:id,email,settings', 'group.user', 'group.assignedUsers'])
            ->chunkById($concurrency, function ($projects): void {
                $targets = $projects
                    ->mapWithKeys(fn (Project $project) => [$project->id => trim((string) ($project->uptime_url ?: $project->url))])
                    ->filter(fn (string $url) => $url !== '');

                if ($targets->isEmpty()) {
                    return;
                }

                $results = $this->probe($targets->all());

                // A failure gets a second chance before it counts: networks hiccup.
                $failed = array_filter($results, fn (array $result) => ! $result['ok']);
                if ($failed !== []) {
                    foreach ($this->probe(array_intersect_key($targets->all(), $failed)) as $id => $retry) {
                        $results[$id] = $retry['ok'] ? $retry : $results[$id];
                    }
                }

                foreach ($projects as $project) {
                    if (isset($results[$project->id])) {
                        $this->record($project, $targets[$project->id], $results[$project->id]);
                    }
                }
            });

        return self::SUCCESS;
    }

    /**
     * Request every URL at once.
     *
     * @param  array<string, string>  $urls  project id => URL
     * @return array<string, array{ok: bool, status: ?int, ms: int, reason: ?string}>
     */
    private function probe(array $urls): array
    {
        $timeout = max(1, (int) config('boogle.uptime.timeout', 10));
        $startedAt = microtime(true);
        $elapsed = [];

        $responses = Http::pool(function (Pool $pool) use ($urls, $timeout, &$elapsed) {
            $requests = [];
            foreach ($urls as $id => $url) {
                $requests[] = $pool->as((string) $id)
                    ->timeout($timeout)
                    ->connectTimeout(min(5, $timeout))
                    ->withoutRedirecting()
                    ->withUserAgent((string) config('boogle.uptime.user_agent'))
                    ->withOptions(['on_stats' => function ($stats) use ($id, &$elapsed): void {
                        $elapsed[(string) $id] = (int) round($stats->getTransferTime() * 1000);
                    }])
                    ->get($url);
            }

            return $requests;
        }, count($urls));

        $results = [];
        foreach ($urls as $id => $url) {
            $response = $responses[(string) $id] ?? null;
            $ms = $elapsed[(string) $id] ?? (int) round((microtime(true) - $startedAt) * 1000);

            if ($response instanceof Response) {
                $failed = $response->clientError() || $response->serverError();
                $results[(string) $id] = [
                    'ok' => ! $failed,
                    'status' => $response->status(),
                    'ms' => $ms,
                    'reason' => $failed ? "Uptime check failed with HTTP status {$response->status()}." : null,
                ];

                continue;
            }

            $results[(string) $id] = [
                'ok' => false,
                'status' => null,
                'ms' => $ms,
                'reason' => $response instanceof Throwable ? $response->getMessage() : 'No response.',
            ];
        }

        return $results;
    }

    /**
     * @param  array{ok: bool, status: ?int, ms: int, reason: ?string}  $result
     */
    private function record(Project $project, string $url, array $result): void
    {
        UptimeCheck::query()->create([
            'project_id' => $project->id,
            'success' => $result['ok'],
            'response_time_ms' => $result['ms'],
            'http_status' => $result['status'],
            'checked_at' => now(),
        ]);

        $fingerprint = hash('sha256', "uptime|offline|{$url}");
        $ongoing = ExceptionRecord::query()
            ->where('project_id', $project->id)
            ->where('exception', 'ProjectOfflineException')
            ->whereIn('status', [ExceptionRecord::STATUS_OPEN, ExceptionRecord::STATUS_READ, ExceptionRecord::STATUS_FIXED])
            ->where(fn ($query) => $query->where('fingerprint', $fingerprint)->orWhere('full_url', $url))
            ->orderBy('created_at')
            ->get();

        if ($result['ok']) {
            $this->recover($project, $ongoing->all());

            return;
        }

        if ($ongoing->isNotEmpty()) {
            return;
        }

        $project->loadMissing('group');
        $issue = ExceptionRecord::nextIssueForProject($project, true);

        $exception = ExceptionRecord::create(array_merge($issue, [
            'project_id' => $project->id,
            'host' => parse_url($url, PHP_URL_HOST) ?: null,
            'method' => 'GET',
            'full_url' => $url,
            'exception' => 'ProjectOfflineException',
            'fingerprint' => $fingerprint,
            'error' => $result['reason'],
            'file_type' => 'uptime',
            'status' => ExceptionRecord::STATUS_OPEN,
            'additional' => [
                'check' => 'uptime',
                'checked_at' => now()->toISOString(),
                'http_status' => $result['status'],
            ],
        ]));

        $project->increment('total_exceptions');
        $project->update(['last_error_at' => now()]);

        foreach ($project->notifiableUsers() as $user) {
            if ($user->wantsMail()) {
                $user->notify(new ProjectOfflineAlert($project, $exception));
            }
        }
    }

    /**
     * @param  list<ExceptionRecord>  $outages
     */
    private function recover(Project $project, array $outages): void
    {
        if ($outages === []) {
            return;
        }

        $recoveredAt = now();
        $latest = null;

        foreach ($outages as $outage) {
            $seconds = max(0, (int) $outage->created_at->diffInSeconds($recoveredAt));
            $human = $outage->created_at->diffForHumans($recoveredAt, true);

            $outage->update([
                'additional' => array_merge($outage->additional ?? [], [
                    'recovered_at' => $recoveredAt->toIso8601String(),
                    'offline_duration_seconds' => $seconds,
                    'offline_duration_human' => $human,
                ]),
            ]);
            $outage->markAs(ExceptionRecord::STATUS_DONE, null, "Service back online; outage lasted {$human}.", true, ExceptionStatusEvent::SOURCE_SYSTEM);
            $latest = $outage;
        }

        foreach ($project->notifiableUsers() as $user) {
            if ($user->wantsMail()) {
                $user->notify(new ProjectOnlineAlert($project, $latest));
            }
        }
    }
}
