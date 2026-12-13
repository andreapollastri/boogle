<?php

namespace App\Http\Middleware;

use App\Mcp\McpScope;
use App\Models\Project;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The door of the MCP server: closed when it is switched off (BOOGLE_MCP_ENABLED), and on
 * /mcp/projects/{project} open only to who can open that project with that token. A project
 * out of reach answers 404, like one that does not exist.
 */
class McpAccess
{
    public function __construct(private readonly McpScope $scope) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('boogle.mcp.enabled', true), 404);

        $id = $request->route('project');
        $this->scope->bind(null);

        if ($id !== null) {
            $project = is_string($id) && Str::isUuid($id)
                ? $this->scope->projects()->whereKey($id)->first()
                : null;

            abort_unless($project instanceof Project, 404, 'No such project within reach of this token.');

            $this->scope->bind($project);
        }

        return $next($request);
    }
}
