<?php

namespace App\Mcp\Tools;

use App\Mcp\IssueData;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnProject;
use App\Models\ExceptionRecord;
use App\Models\ExceptionStatusEvent;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('issue-history')]
#[Title('Issue history')]
#[Description('What happened to the issues of a project over time. Without `issue`: the changes of status in the period, newest first (who moved which issue from what to what, from where, with which note), how many issues arrived and how many were fixed or closed. With `issue`: the whole story of that one error, every occurrence with its status, how many a day, and every change with its note. Use it to see what was fixed and how, and whether an error is new or has come back.')]
#[IsReadOnly]
class IssueHistoryTool extends Tool
{
    use WorksOnProject;

    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:730'],
            'to' => ['nullable', 'string', 'in:'.implode(',', ExceptionRecord::statuses())],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $days = (int) ($data['days'] ?? 30);
        $from = CarbonImmutable::today()->subDays($days - 1);
        $reference = $request->get('issue');

        if (is_string($reference) && trim($reference) !== '') {
            return $this->ofOneError($scope->locate($request->get('project'), $reference), $from, $days);
        }

        $project = $scope->project($request->get('project'));

        $events = ExceptionStatusEvent::query()
            ->whereIn('exception_id', $project->exceptions()->select('id'))
            ->where('created_at', '>=', $from)
            ->when($data['to'] ?? null, fn ($query, string $status) => $query->where('to_status', $status))
            ->with(['user:id,name', 'exception:id,project_id,issue_prefix,issue_number,exception,error'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(40, ['*'], 'page', (int) ($data['page'] ?? 1));

        $reached = ExceptionStatusEvent::query()
            ->whereIn('exception_id', $project->exceptions()->select('id'))
            ->where('created_at', '>=', $from)
            ->selectRaw('to_status, COUNT(*) as total')
            ->groupBy('to_status')
            ->pluck('total', 'to_status');

        return Response::structured([
            'project' => ['id' => $project->id, 'title' => $project->title],
            'period' => ['days' => $days, 'from' => $from->toDateString(), 'to' => now()->toDateString()],
            'arrived' => $project->exceptions()->where('created_at', '>=', $from)->count(),
            'moved_to' => collect(ExceptionRecord::statuses())->mapWithKeys(fn (string $status): array => [$status => (int) ($reached[$status] ?? 0)])->all(),
            'total' => $events->total(),
            'page' => $events->currentPage(),
            'last_page' => $events->lastPage(),
            'changes' => $events->getCollection()->map(fn (ExceptionStatusEvent $event): array => IssueData::event($event) + array_filter([
                'exception' => $event->exception?->exception,
                'error' => IssueData::cut($event->exception?->error),
            ]))->all(),
        ]);
    }

    /**
     * The story of one error across all its occurrences.
     */
    private function ofOneError(ExceptionRecord $issue, CarbonImmutable $from, int $days): ResponseFactory
    {
        $occurrences = IssueData::same($issue)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'project_id', 'status', 'created_at', 'issue_prefix', 'issue_number']);

        $perDay = IssueData::same($issue)
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at)')
            ->get()
            ->map(fn ($row): array => ['date' => Carbon::parse($row->day)->toDateString(), 'times' => (int) $row->total])
            ->all();

        $changes = ExceptionStatusEvent::query()
            ->whereIn('exception_id', IssueData::same($issue)->select('id'))
            ->with(['user:id,name', 'exception:id,project_id,issue_prefix,issue_number'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        return Response::structured([
            'project' => ['id' => $issue->project_id, 'title' => $issue->project?->title],
            'error' => IssueData::row($issue),
            'seen' => IssueData::occurrences($issue),
            'period' => ['days' => $days, 'from' => $from->toDateString(), 'to' => now()->toDateString()],
            'per_day' => $perDay,
            'occurrences' => $occurrences->map(fn (ExceptionRecord $occurrence): array => [
                'issue_code' => $occurrence->issue_code,
                'id' => $occurrence->id,
                'status' => $occurrence->status,
                'created_at' => $occurrence->created_at?->toIso8601String(),
            ])->all(),
            'changes' => $changes->map(fn (ExceptionStatusEvent $event): array => IssueData::event($event))->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->projectProperty($schema) + [
            'issue' => $schema->string()->description('An issue code (#BUG42) or id: the story of that one error instead of the whole project.'),
            'days' => $schema->integer()->min(1)->max(730)->default(30)->description('How many days back. 30 by default.'),
            'to' => $schema->string()->enum(ExceptionRecord::statuses())->description('Only the changes that moved an issue to this status, e.g. FIXED to see what was fixed. Without `issue` only.'),
            'page' => $schema->integer()->min(1)->default(1)->description('The page of changes, 40 a page. Without `issue` only.'),
        ];
    }
}
