<?php

namespace App\Mcp\Tools;

use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnProject;
use App\Models\ExceptionRecord;
use App\Support\UptimeOverview;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('uptime-report')]
#[Title('Uptime report')]
#[Description('The uptime of a project: whether it answers now, the last check, uptime and average response time over 30 days, each day with its checks, and the outages on record with when they began, when the site came back and how long they lasted.')]
#[IsReadOnly]
class UptimeReportTool extends Tool
{
    use WorksOnProject;

    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $project = $scope->project($request->get('project'));
        $overview = UptimeOverview::for($project);

        $outages = $project->exceptions()
            ->where('exception', 'ProjectOfflineException')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(function (ExceptionRecord $outage): array {
                $additional = $outage->additional ?? [];

                return array_filter([
                    'issue_code' => $outage->issue_code,
                    'id' => $outage->id,
                    'status' => $outage->status,
                    'began_at' => $outage->created_at?->toIso8601String(),
                    'recovered_at' => isset($additional['recovered_at']) ? Carbon::parse($additional['recovered_at'])->toIso8601String() : null,
                    'duration' => $additional['offline_duration_human'] ?? null,
                    'duration_seconds' => $additional['offline_duration_seconds'] ?? null,
                    'reason' => $outage->error,
                ], fn ($value) => $value !== null);
            })
            ->all();

        return Response::structured([
            'project' => ['id' => $project->id, 'title' => $project->title, 'url' => $project->url],
            'uptime' => Arr::except($overview, ['days', 'buckets']),
            'days' => array_values(array_filter($overview['days'], fn (array $day): bool => $day['checks'] > 0)),
            'outages' => $outages,
            'kept_for_days' => [
                'checks' => (int) config('boogle.retention.uptime_days'),
                'outages' => (int) config('boogle.retention.outages_days'),
            ],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->projectProperty($schema);
    }
}
