<?php

namespace App\Mcp\Tools;

use App\Mcp\IssueBrief;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnProject;
use App\Models\ExceptionRecord;
use App\Models\ExceptionStatusEvent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('prepare-fix')]
#[Title('Prepare a fix')]
#[Description('The brief to fix an exception in the local repository of the application: what broke, the files and lines to open (relative to the root of the repository), the request to reproduce it with, the runtime, how the same error was fixed before, and the steps to follow and to report back. Call it when you are about to work on an issue. Like opening it in the panel, it moves an Open issue to Read so the team sees someone is on it; pass acknowledge false to leave the status alone.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class PrepareFixTool extends Tool
{
    use WorksOnProject;

    public function handle(Request $request, McpScope $scope): Response
    {
        $data = $request->validate([
            'acknowledge' => ['nullable', 'boolean'],
        ]);

        $issue = $scope->locate($request->get('project'), $request->get('issue'));

        if (($data['acknowledge'] ?? true) && $issue->status === ExceptionRecord::STATUS_OPEN && ! ExceptionRecord::isOutageExceptionType($issue->exception)) {
            $issue->markAs(ExceptionRecord::STATUS_READ, $scope->user(), 'Picked up to be fixed from an AI client.', true, ExceptionStatusEvent::SOURCE_MCP);
        }

        return Response::text(IssueBrief::for($issue));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->projectProperty($schema) + [
            'issue' => $schema->string()->required()->description('The issue to fix: its code (#BUG42) or its id from list-issues.'),
            'acknowledge' => $schema->boolean()->default(true)->description('Move an Open issue to Read, as opening it in the panel does. True by default.'),
        ];
    }
}
