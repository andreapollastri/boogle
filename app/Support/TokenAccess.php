<?php

namespace App\Support;

use Laravel\Sanctum\Contracts\HasAbilities;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * What a personal access token opens: everything its owner can reach (the admin API and the MCP
 * server), the MCP server only, or the MCP server for one project only. Tokens made before the
 * MCP server existed carry `*` and keep working everywhere.
 */
final class TokenAccess
{
    public const FULL = 'full';

    public const MCP = 'mcp';

    public const PROJECT = 'project';

    public const ABILITY_API = 'api';

    public const ABILITY_MCP = 'mcp';

    private const PROJECT_PREFIX = 'project:';

    /**
     * @return list<string>
     */
    public static function abilities(string $access, ?string $projectId = null): array
    {
        return match ($access) {
            self::MCP => [self::ABILITY_MCP],
            self::PROJECT => [self::ABILITY_MCP, self::PROJECT_PREFIX.$projectId],
            default => ['*'],
        };
    }

    /**
     * The projects a token is limited to, or null when it reaches every project of its owner.
     *
     * @return list<string>|null
     */
    public static function projectIds(?HasAbilities $token): ?array
    {
        if (! $token instanceof PersonalAccessToken) {
            return null;
        }

        $ids = collect($token->abilities ?? [])
            ->filter(fn ($ability): bool => is_string($ability) && str_starts_with($ability, self::PROJECT_PREFIX))
            ->map(fn (string $ability): string => substr($ability, strlen(self::PROJECT_PREFIX)))
            ->values()
            ->all();

        return $ids === [] ? null : $ids;
    }

    /**
     * @param  list<string>|null  $abilities
     * @return array{access: string, project_id: ?string}
     */
    public static function describe(?array $abilities): array
    {
        $abilities ??= ['*'];

        if (in_array('*', $abilities, true)) {
            return ['access' => self::FULL, 'project_id' => null];
        }

        foreach ($abilities as $ability) {
            if (is_string($ability) && str_starts_with($ability, self::PROJECT_PREFIX)) {
                return ['access' => self::PROJECT, 'project_id' => substr($ability, strlen(self::PROJECT_PREFIX))];
            }
        }

        return ['access' => self::MCP, 'project_id' => null];
    }
}
