<?php

namespace App\Support;

use App\Models\User;

/**
 * The projects of the sidebar and of the ⌘K palette: every project the user can open,
 * with its health and how many exceptions nobody has looked at yet.
 */
final class Navigation
{
    /**
     * @return list<array{id: string, title: string, host: ?string, group: ?string, open: int, health: string}>
     */
    public static function projects(User $user): array
    {
        return $user->accessibleProjectsQuery()
            ->withHealth()
            ->with('group:id,title')
            ->orderBy('title')
            ->orderBy('id')
            ->get(['projects.id', 'projects.title', 'projects.url', 'projects.group_id', 'projects.uptime_enabled'])
            ->map(fn ($project): array => [
                'id' => $project->id,
                'title' => $project->title,
                'host' => $project->url ? (parse_url($project->url, PHP_URL_HOST) ?: $project->url) : null,
                'group' => $project->group?->title,
                'open' => (int) $project->open_count,
                'health' => $project->healthStatus(),
            ])
            ->values()
            ->all();
    }
}
