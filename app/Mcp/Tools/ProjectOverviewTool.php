<?php

namespace App\Mcp\Tools;

use App\Http\Presenters\ProjectPresenter;
use App\Mcp\IssueData;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnProject;
use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Support\Activity;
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

#[Name('project-overview')]
#[Title('Project overview')]
#[Description('How a project is doing: its health and uptime over 30 days, exceptions by status, how many arrived in the last 24 hours, exceptions and outages per day over the period, and the errors that came back most often in it (one row per distinct error, with how many times and its latest issue code). Use it to answer questions about the state of a project and to decide what to fix first.')]
#[IsReadOnly]
class ProjectOverviewTool extends Tool
{
    use WorksOnProject;

    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ]);

        $project = $scope->project($request->get('project'));
        $days = (int) ($data['days'] ?? 14);
        $from = now()->subDays($days - 1)->startOfDay();

        $counts = $project->exceptions()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $card = Project::query()->whereKey($project->id)->withHealth()->with('group:id,title')->firstOrFail();

        return Response::structured([
            'project' => ProjectPresenter::card($card) + [
                'issue_prefix' => $card->group?->issue_prefix ? strtoupper($card->group->issue_prefix) : 'BUG',
                'created_at' => $card->created_at?->toIso8601String(),
            ],
            'exceptions' => [
                'by_status' => collect(ExceptionRecord::statuses())->mapWithKeys(fn (string $status): array => [$status => (int) ($counts[$status] ?? 0)])->all(),
                'last_24h' => $project->exceptions()->where('created_at', '>=', now()->subDay())->count(),
                'in_period' => $project->exceptions()->where('created_at', '>=', $from)->count(),
            ],
            'period' => ['days' => $days, 'from' => $from->toDateString(), 'to' => now()->toDateString()],
            'activity' => Activity::daily([$project->id], $days),
            'top_errors' => $this->topErrors($project, $from),
            'uptime' => Arr::except(UptimeOverview::for($project), ['days', 'buckets']),
        ]);
    }

    /**
     * The errors seen most often in the period, each with its latest occurrence.
     *
     * @return list<array<string, mixed>>
     */
    private function topErrors(Project $project, Carbon $from): array
    {
        $top = $project->exceptions()
            ->where('created_at', '>=', $from)
            ->whereNotNull('fingerprint')
            ->where(fn ($query) => $query->whereNull('issue_prefix')->orWhere('issue_prefix', '!=', 'OUT'))
            ->selectRaw('fingerprint, COUNT(*) as total, MIN(created_at) as first_seen, MAX(created_at) as last_seen')
            ->groupBy('fingerprint')
            ->orderByDesc('total')
            ->orderByDesc('last_seen')
            ->limit(10)
            ->get();

        if ($top->isEmpty()) {
            return [];
        }

        $latest = $project->exceptions()
            ->whereIn('fingerprint', $top->pluck('fingerprint'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->unique('fingerprint')
            ->keyBy('fingerprint');

        return $top->map(function ($row) use ($latest): ?array {
            $exception = $latest->get($row->fingerprint);

            return $exception ? IssueData::row($exception) + [
                'times_in_period' => (int) $row->total,
                'first_seen_in_period' => Carbon::parse($row->first_seen)->toIso8601String(),
                'last_seen' => Carbon::parse($row->last_seen)->toIso8601String(),
            ] : null;
        })->filter()->values()->all();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->projectProperty($schema) + [
            'days' => $schema->integer()->min(1)->max(90)->default(14)->description('How many days back the activity and the most frequent errors look. 14 by default, 90 at most.'),
        ];
    }
}
