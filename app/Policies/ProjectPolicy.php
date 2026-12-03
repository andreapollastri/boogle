<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Who opens a project and who manages it.
 *
 * - view: administrators, the project's members and the members of its group;
 * - manage (settings, installation, token, delete): administrators and the project's owners.
 */
class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->canAccessProject($project);
    }

    public function manage(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->ownsProject($project);
    }
}
