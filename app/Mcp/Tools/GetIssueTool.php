<?php

namespace App\Mcp\Tools;

use App\Http\Presenters\ExceptionPresenter;
use App\Mcp\IssueData;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnProject;
use App\Models\ExceptionRecord;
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

#[Name('get-issue')]
#[Title('Get an issue')]
#[Description('Everything Boogle knows about one exception: class and message, file and line, the stack trace with paths relative to the root of the application (the frames of the application are the ones with vendor false; culprit is the first of them), the request that failed, the runtime, how often and since when the same error has been seen, its other occurrences, the history of its statuses with the notes, and the notes left when the same error was fixed before. Reading does not change its status.')]
#[IsReadOnly]
class GetIssueTool extends Tool
{
    use WorksOnProject;

    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $issue = $scope->locate($request->get('project'), $request->get('issue'));
        $issue->load('statusEvents.user');

        $others = IssueData::same($issue)
            ->whereKeyNot($issue->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'project_id', 'status', 'created_at', 'issue_prefix', 'issue_number']);

        return Response::structured([
            'issue' => IssueData::detail($issue),
            'seen' => IssueData::occurrences($issue),
            'other_occurrences' => $others->map(fn (ExceptionRecord $other): array => [
                'issue_code' => $other->issue_code,
                'id' => $other->id,
                'status' => $other->status,
                'created_at' => $other->created_at?->toIso8601String(),
            ])->all(),
            'history' => ExceptionPresenter::history($issue),
            'earlier_fixes' => IssueData::resolutions($issue),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->projectProperty($schema) + [
            'issue' => $schema->string()->required()->description('The issue: its code (#BUG42, OUT3) or its id from list-issues.'),
        ];
    }
}
