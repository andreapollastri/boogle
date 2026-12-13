<?php

namespace App\Mcp\Tools;

use App\Mcp\IssueData;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnProject;
use App\Models\ExceptionRecord;
use App\Support\ExceptionFilters;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-issues')]
#[Title('List issues')]
#[Description('The exceptions and outages of a project, newest first. By default the unresolved ones (Open and Read), one row per distinct error with how many times it was seen. Filter by status, kind, dates, or text (class, message, file, address; an issue code such as #BUG42 matches exactly). Every row has the issue code to pass to get-issue, prepare-fix and update-issue-status. Without a project on /mcp it lists across every project the token reaches.')]
#[IsReadOnly]
class ListIssuesTool extends Tool
{
    use WorksOnProject;

    private const STATUSES = ['UNRESOLVED', 'OPEN', 'READ', 'FIXED', 'DONE', 'ALL'];

    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', 'in:'.implode(',', self::STATUSES)],
            'kind' => ['nullable', 'string', 'in:'.implode(',', ExceptionFilters::KINDS)],
            'search' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'grouped' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $reference = $request->get('project');
        $everywhere = ! $scope->bound() && ! (is_string($reference) && trim($reference) !== '') && $scope->projects()->count() > 1;
        $project = $everywhere ? null : $scope->project($reference);

        $status = $data['status'] ?? 'UNRESOLVED';
        $filters = ExceptionFilters::fromArray([
            'status' => $status === 'UNRESOLVED' ? 'ALL' : $status,
            'kind' => $data['kind'] ?? 'all',
            'search' => $data['search'] ?? null,
            'date_from' => $data['date_from'] ?? null,
            'date_to' => $data['date_to'] ?? null,
            'grouped' => $data['grouped'] ?? true,
        ]);

        $base = fn () => $project
            ? $project->exceptions()->getQuery()
            : ExceptionRecord::query()->whereIn('project_id', $scope->projects()->select('projects.id'));

        $issues = ExceptionFilters::order(
            $filters->apply($base())
                ->when($status === 'UNRESOLVED', fn ($query) => $query->whereIn('status', [ExceptionRecord::STATUS_OPEN, ExceptionRecord::STATUS_READ]))
                ->when(! $project, fn ($query) => $query->with('project:id,title'))
        )->paginate((int) ($data['per_page'] ?? 20), ['*'], 'page', (int) ($data['page'] ?? 1));

        // How many times each error on this page was seen overall, in its own project.
        $seen = $base()
            ->whereIn('fingerprint', $issues->pluck('fingerprint')->filter()->unique())
            ->selectRaw('project_id, fingerprint, COUNT(*) as total')
            ->groupBy('project_id', 'fingerprint')
            ->get()
            ->mapWithKeys(fn ($row): array => [$row->project_id.'|'.$row->fingerprint => (int) $row->total]);

        $counts = $filters->apply($base(), withStatus: false)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Response::structured([
            'project' => $project ? ['id' => $project->id, 'title' => $project->title] : null,
            'filters' => ['status' => $status] + array_filter($filters->toArray(), fn ($value) => $value !== null && $value !== 'ALL'),
            'total' => $issues->total(),
            'page' => $issues->currentPage(),
            'last_page' => $issues->lastPage(),
            'per_page' => $issues->perPage(),
            'by_status' => collect(ExceptionRecord::statuses())->mapWithKeys(fn (string $s): array => [$s => (int) ($counts[$s] ?? 0)])->all(),
            'issues' => $issues->getCollection()
                ->map(fn (ExceptionRecord $issue): array => IssueData::row($issue, $seen[$issue->project_id.'|'.$issue->fingerprint] ?? 1))
                ->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->projectProperty($schema, 'The project: an id from list-projects (its exact title or host works too). Leave it out to list across every project the token reaches.') + [
            'status' => $schema->string()->enum(self::STATUSES)->default('UNRESOLVED')->description('UNRESOLVED (Open and Read, the default), OPEN, READ, FIXED, DONE or ALL.'),
            'kind' => $schema->string()->enum(ExceptionFilters::KINDS)->default('all')->description('all, bug (errors of the application), outage (the site did not answer) or group (issues with the prefix of their group).'),
            'search' => $schema->string()->description('Text to look for in the class, the message, the file, the address and the host; or an issue code such as #BUG42.'),
            'date_from' => $schema->string()->format('date')->description('Only issues from this day on (YYYY-MM-DD).'),
            'date_to' => $schema->string()->format('date')->description('Only issues up to this day (YYYY-MM-DD).'),
            'grouped' => $schema->boolean()->default(true)->description('One row per distinct error (its latest occurrence, with how many times it was seen). False lists every occurrence.'),
            'page' => $schema->integer()->min(1)->default(1)->description('The page of results.'),
            'per_page' => $schema->integer()->min(1)->max(50)->default(20)->description('Rows per page, 50 at most.'),
        ];
    }
}
