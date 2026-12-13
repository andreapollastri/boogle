<?php

namespace App\Mcp\Tools\Concerns;

use App\Mcp\McpScope;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * The `project` argument of a tool: asked for on /mcp, absent on /mcp/projects/{id}, where the
 * endpoint already says which project it is.
 */
trait WorksOnProject
{
    /**
     * @return array<string, Type>
     */
    protected function projectProperty(JsonSchema $schema, string $description = 'The project: an id from list-projects (its exact title or host works too). Leave it out when the token reaches one project only.'): array
    {
        if (app(McpScope::class)->bound()) {
            return [];
        }

        return ['project' => $schema->string()->description($description)];
    }
}
