<?php

namespace App\Mcp\Tools;

use App\Mcp\IssueData;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnProject;
use App\Models\ExceptionRecord;
use App\Models\ExceptionStatusEvent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('update-issue-status')]
#[Title('Update the status of an issue')]
#[Description('Move an exception to another status, with a note: OPEN (nobody looked at it, or reopen), READ (someone is on it), FIXED (a fix was made and waits to be verified) or DONE (verified and closed). After fixing an issue in the code, set FIXED and say in the note what changed (files, commit or pull request); leave DONE to a person unless they ask. all_occurrences moves the earlier-stage occurrences of the same error too. The change goes into the history of the issue under the name of the token owner, marked as made from MCP. Outages close by themselves and cannot be changed here.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateIssueStatusTool extends Tool
{
    use WorksOnProject;

    public function handle(Request $request, McpScope $scope): Response|ResponseFactory
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', ExceptionRecord::statuses())],
            'comment' => ['nullable', 'string', 'max:10000'],
            'all_occurrences' => ['nullable', 'boolean'],
        ]);

        $issue = $scope->locate($request->get('project'), $request->get('issue'));

        if (ExceptionRecord::isOutageExceptionType($issue->exception)) {
            return Response::error("{$issue->issue_code} is an outage: it closes by itself when the site answers again, and is not changed from here.");
        }

        $user = $scope->user();
        $status = $data['status'];
        $comment = $data['comment'] ?? null;
        $changed = $issue->markAs($status, $user, $comment, true, ExceptionStatusEvent::SOURCE_MCP);

        // The same error at an earlier stage follows; what is already further on stays where it is.
        $earlier = array_slice(ExceptionRecord::statuses(), 0, (int) array_search($status, ExceptionRecord::statuses(), true));
        $moved = [];

        if (($data['all_occurrences'] ?? false) && $earlier !== []) {
            foreach (IssueData::same($issue)->whereKeyNot($issue->id)->whereIn('status', $earlier)->limit(500)->cursor() as $other) {
                if ($other->markAs($status, $user, $comment, true, ExceptionStatusEvent::SOURCE_MCP)) {
                    $moved[] = $other->issue_code ?? $other->id;
                }
            }
        }

        return Response::structured([
            'changed' => $changed,
            'message' => $changed
                ? "{$issue->issue_code} set to {$status}.".($moved !== [] ? ' '.count($moved).' more occurrence'.(count($moved) === 1 ? '' : 's').' of the same error moved with it.' : '')
                : "{$issue->issue_code} was already {$status}.".($moved !== [] ? ' '.count($moved).' more occurrence'.(count($moved) === 1 ? '' : 's').' of the same error moved to it.' : ''),
            'issue' => IssueData::row($issue->fresh()->setRelation('project', $issue->project)),
            'also_moved' => $moved,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->projectProperty($schema) + [
            'issue' => $schema->string()->required()->description('The issue: its code (#BUG42) or its id from list-issues.'),
            'status' => $schema->string()->required()->enum(ExceptionRecord::statuses())->description('OPEN, READ, FIXED or DONE.'),
            'comment' => $schema->string()->description('The note that goes into the history: what was done and where (files, commit, pull request), or why it is closed.'),
            'all_occurrences' => $schema->boolean()->default(false)->description('Also move the other occurrences of the same error that are at an earlier stage.'),
        ];
    }
}
