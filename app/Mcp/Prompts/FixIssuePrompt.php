<?php

namespace App\Mcp\Prompts;

use App\Mcp\IssueBrief;
use App\Mcp\McpScope;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('fix-issue')]
#[Title('Fix an issue')]
#[Description('Fix one exception in the repository you have open: the brief of the issue (what broke, where, the request, earlier fixes) and the steps to follow, ending with the report back to Boogle.')]
class FixIssuePrompt extends Prompt
{
    public function handle(Request $request, McpScope $scope): Response
    {
        $issue = $scope->locate($request->get('project'), $request->get('issue'));

        return Response::text(
            "Fix this issue in the repository that is open here. Work through the steps at the end of the brief, and show me the change before you report it to Boogle.\n\n".IssueBrief::for($issue)
        );
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return array_values(array_filter([
            new Argument('issue', 'The issue to fix: its code (#BUG42) or its id.', required: true),
            app(McpScope::class)->bound() ? null : new Argument('project', 'The project, when the token reaches more than one: its id, exact title or host.', required: false),
        ]));
    }
}
