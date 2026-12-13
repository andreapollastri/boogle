<?php

namespace App\Mcp\Tools;

use App\Http\Presenters\ProjectPresenter;
use App\Mcp\McpScope;
use App\Models\Project;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-projects')]
#[Title('List projects')]
#[Description('The projects this token reaches, each with its address, its health (online, offline, or uptime checks disabled), how many exceptions are open and unresolved, when the last one arrived, and the MCP endpoint bound to it alone. Start here when you do not know the id of a project.')]
#[IsReadOnly]
class ListProjectsTool extends Tool
{
    public function handle(McpScope $scope): ResponseFactory
    {
        $projects = $scope->projects()
            ->withHealth()
            ->with('group:id,title')
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        return Response::structured([
            'count' => $projects->count(),
            'bound_to' => $scope->bound()?->id,
            'projects' => $projects->map(fn (Project $project): array => ProjectPresenter::card($project) + [
                'mcp_url' => route('mcp.project', $project->id),
            ])->all(),
        ]);
    }
}
