<?php

namespace App\Http\Presenters;

use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Models\User;

/**
 * Projects as the pages receive them. Never the API token: only the installation and settings
 * pages add it, for the people who manage the project.
 */
final class ProjectPresenter
{
    /**
     * The header every project page shares: name, address, health, tabs.
     *
     * @return array<string, mixed>
     */
    public static function header(Project $project, User $user): array
    {
        $project->loadMissing('group:id,title,issue_prefix');

        return [
            'id' => $project->id,
            'title' => $project->title,
            'url' => $project->url,
            'host' => self::host($project->url),
            'health' => $project->healthStatus(),
            'open' => $project->exceptions()->where('status', ExceptionRecord::STATUS_OPEN)->count(),
            'group' => $project->group ? ['id' => $project->group->id, 'title' => $project->group->title] : null,
            'can_manage' => $user->can('manage', $project),
            'mcp' => (bool) config('boogle.mcp.enabled', true),
        ];
    }

    /**
     * A project in a list, with its health (needs Project::withHealth()).
     *
     * @return array<string, mixed>
     */
    public static function card(Project $project): array
    {
        return [
            'id' => $project->id,
            'title' => $project->title,
            'url' => $project->url,
            'host' => self::host($project->url),
            'description' => $project->description,
            'group' => $project->group ? ['id' => $project->group->id, 'title' => $project->group->title] : null,
            'health' => $project->healthStatus(),
            'is_offline' => (bool) ($project->is_offline ?? false),
            'open_count' => (int) ($project->open_count ?? 0),
            'unresolved_count' => (int) ($project->unresolved_count ?? 0),
            'total_exceptions' => (int) $project->total_exceptions,
            'last_error_at' => $project->last_error_at?->toIso8601String(),
        ];
    }

    public static function host(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return parse_url($url, PHP_URL_HOST) ?: $url;
    }
}
