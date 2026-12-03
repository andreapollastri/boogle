<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ProjectGroup;
use App\Rules\GroupIssuePrefix;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(Request $request): Response
    {
        $groups = $request->user()
            ->visibleGroupsQuery()
            ->withCount(['projects', 'assignedUsers'])
            ->with([
                'projects' => fn ($q) => $q->select('id', 'title', 'group_id')->orderBy('title'),
                'assignedUsers:id,name',
            ])
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        return Inertia::render('groups/index', [
            'groups' => $groups->map(fn (ProjectGroup $g) => [
                'id' => $g->id,
                'title' => $g->title,
                'description' => $g->description,
                'issue_prefix' => $g->issue_prefix ? strtoupper($g->issue_prefix) : null,
                'projects' => $g->projects->map(fn ($p) => ['id' => $p->id, 'title' => $p->title])->all(),
                'members' => $g->assignedUsers->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->all(),
                'projects_count' => (int) $g->projects_count,
                'members_count' => (int) $g->assigned_users_count,
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $group = $request->user()->projectGroups()->create($this->validated($request));

        return back()->with('success', "Group {$group->title} created.");
    }

    public function update(Request $request, ProjectGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $group->user_id === $request->user()->id, 403);

        $group->update($this->validated($request));

        return back()->with('success', "Group {$group->title} saved.");
    }

    public function destroy(Request $request, ProjectGroup $group): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $group->user_id === $request->user()->id, 403);
        $group->delete();

        return back()->with('success', "Group {$group->title} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'issue_prefix' => ['nullable', 'string', new GroupIssuePrefix],
        ]);

        $data['issue_prefix'] = filled($data['issue_prefix'] ?? null) ? strtoupper($data['issue_prefix']) : null;

        return $data;
    }
}
