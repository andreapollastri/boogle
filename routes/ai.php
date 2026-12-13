<?php

use App\Mcp\Servers\BoogleServer;
use App\Support\TokenAccess;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| MCP server
|--------------------------------------------------------------------------
|
| For AI clients (Claude Code, Cursor, VS Code…), with a personal access
| token in the `Authorization: Bearer …` header. A token never reaches more
| than its owner does in the panel.
|
|   /mcp                      every project the token reaches
|   /mcp/projects/{project}   one project: the endpoint to keep in the
|                             repository of the application it watches
|
*/

$middleware = ['auth:sanctum', 'ability:'.TokenAccess::ABILITY_MCP, 'throttle:mcp', 'mcp'];

Mcp::web('/mcp', BoogleServer::class)->middleware($middleware)->name('mcp');

Mcp::web('/mcp/projects/{project}', BoogleServer::class)->middleware($middleware)->name('mcp.project');
