<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Presenters\ExceptionPresenter;
use App\Http\Presenters\ProjectPresenter;
use App\Mcp\IssueData;
use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Models\User;
use App\Support\Activity;
use App\Support\UptimeOverview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $visibleGroups = $user->visibleGroupsQuery()->withCount('projects')->orderBy('title')->orderBy('id')->get();
        $selectedGroupId = $request->string('group_id')->toString() ?: null;

        if ($selectedGroupId && ! $visibleGroups->contains('id', $selectedGroupId)) {
            abort(404);
        }

        $projects = $user->accessibleProjectsQuery()
            ->when($selectedGroupId, fn ($query) => $query->where('group_id', $selectedGroupId))
            ->withHealth()
            ->with('group:id,title')
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        $activity = Activity::perProject($projects->pluck('id')->all(), 14);

        return Inertia::render('projects/index', [
            'projects' => $projects->map(fn (Project $p) => ProjectPresenter::card($p) + [
                'activity' => $activity[$p->id] ?? [],
                'can_manage' => $user->can('manage', $p),
            ])->all(),
            'groups' => $visibleGroups->map(fn ($g) => [
                'id' => $g->id,
                'title' => $g->title,
                'projects_count' => (int) $g->projects_count,
            ])->all(),
            'selectedGroupId' => $selectedGroupId,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('projects/create', [
            'groups' => $this->groupOptions($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $project = Project::create($data);
        $project->users()->attach($request->user()->id, ['is_owner' => true]);

        return redirect()->route('panel.projects.installation', $project)
            ->with('success', 'Project created. Wire the client to start receiving exceptions.');
    }

    public function show(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);
        $user = $request->user();

        $statusCounts = $project->exceptions()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $unresolved = $project->exceptions()
            ->whereIn('status', [ExceptionRecord::STATUS_OPEN, ExceptionRecord::STATUS_READ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $project->load(['users', 'group.user', 'group.assignedUsers']);

        $team = $project->users->mapWithKeys(fn (User $member) => [$member->id => [
            'id' => $member->id,
            'name' => $member->name,
            'email' => $member->email,
            'role' => $member->pivot->is_owner ? 'owner' : ($member->isAdmin() ? 'admin' : 'member'),
        ]]);

        if ($project->group) {
            foreach (collect([$project->group->user])->filter()->concat($project->group->assignedUsers) as $member) {
                if (! $team->has($member->id)) {
                    $team->put($member->id, [
                        'id' => $member->id,
                        'name' => $member->name,
                        'email' => $member->email,
                        'role' => 'group',
                    ]);
                }
            }
        }

        return Inertia::render('projects/show', [
            'project' => ProjectPresenter::header($project, $user) + [
                'key' => $project->key,
                'description' => $project->description,
                'total_exceptions' => (int) $project->total_exceptions,
                'last_error_at' => $project->last_error_at?->toIso8601String(),
                'created_at' => $project->created_at?->toIso8601String(),
                'prefix' => $project->group?->issue_prefix ? strtoupper($project->group->issue_prefix) : 'BUG',
            ],
            'counts' => collect(ExceptionRecord::statuses())->mapWithKeys(fn ($s) => [$s => (int) ($statusCounts[$s] ?? 0)])->all(),
            'last24h' => $project->exceptions()->where('created_at', '>=', now()->subDay())->count(),
            'unresolved' => $unresolved->map(fn ($e) => ExceptionPresenter::row($e))->all(),
            'activity' => Activity::daily([$project->id], 14),
            'team' => $team->sortBy(fn ($m) => mb_strtolower($m['name']))->values()->all(),
            'uptime' => UptimeOverview::for($project),
        ]);
    }

    public function edit(Request $request, Project $project): Response
    {
        Gate::authorize('manage', $project);

        return Inertia::render('projects/settings', [
            'project' => ProjectPresenter::header($project, $request->user()) + [
                'description' => $project->description,
                'uptime_enabled' => (bool) $project->uptime_enabled,
                'uptime_url' => $project->uptime_url,
                'group_id' => $project->group_id,
                'api_token' => $project->api_token,
            ],
            'groups' => $this->groupOptions($request->user()),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        $project->update($this->validated($request, $project));

        return back()->with('success', 'Project settings saved.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);
        $project->delete();

        return redirect()->route('panel.projects.index')->with('success', "{$project->title} was deleted.");
    }

    public function installation(Request $request, Project $project): Response
    {
        Gate::authorize('manage', $project);

        return Inertia::render('projects/installation', [
            'project' => ProjectPresenter::header($project, $request->user()),
            'credentials' => [
                'key' => $project->key,
                'token' => $project->api_token,
                'endpoint' => url('/api/log'),
            ],
            'received' => $project->exceptions()->exists(),
        ]);
    }

    /**
     * The MCP server of this project: its endpoint, how to add it to an AI client in the
     * repository of the application, and the person's tokens for it. For everyone who can open
     * the project, since everyone who can open it can triage it.
     */
    public function mcp(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);
        abort_unless((bool) config('boogle.mcp.enabled', true), 404);

        return Inertia::render('projects/mcp', [
            'project' => ProjectPresenter::header($project, $request->user()),
            'endpoint' => route('mcp.project', $project->id),
            'accountEndpoint' => route('mcp'),
            'tokens' => ProfileController::tokens($request->user(), $project->id),
            // Shown once, right after it is made.
            'plainToken' => $request->session()->get('plain_token'),
            // An issue of this project to name in the examples, when there is one to fix.
            'example' => $project->exceptions()
                ->whereIn('status', [ExceptionRecord::STATUS_OPEN, ExceptionRecord::STATUS_READ])
                ->where('exception', '!=', 'ProjectOfflineException')
                ->latest('created_at')
                ->first()?->issue_code ?? '#BUG42',
            'privacy' => [
                'request' => IssueData::requestMode(),
                'user' => (bool) config('boogle.mcp.show_user', false),
                'headers' => (bool) config('boogle.ui.show_http_headers', true),
                'session' => (bool) config('boogle.ui.show_http_session', true),
            ],
        ]);
    }

    public function regenerateToken(Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);
        $project->regenerateApiToken();

        return back()->with('success', 'A new API token was generated: update BOOGLE_KEY in the monitored app.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Project $project = null): array
    {
        $request->merge(['uptime_enabled' => $request->boolean('uptime_enabled')]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url:http,https', 'max:500'],
            'uptime_enabled' => ['required', 'boolean'],
            'uptime_url' => ['nullable', 'url:http,https', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'group_id' => ['nullable', 'uuid', 'exists:project_groups,id'],
        ]);

        $data['uptime_url'] = ($data['uptime_url'] ?? null) ?: null;
        $user = $request->user();

        // Only administrators file a project in a group: the group decides who else sees it.
        if (! $user->isAdmin()) {
            if ($project) {
                unset($data['group_id']);
            } else {
                $data['group_id'] = null;
            }
        } elseif (! empty($data['group_id']) && ! $user->visibleGroupsQuery()->where('project_groups.id', $data['group_id'])->exists()) {
            abort(403);
        }

        return $data;
    }

    /**
     * @return list<array{id: string, title: string, prefix: ?string}>|null
     */
    private function groupOptions(User $user): ?array
    {
        if (! $user->isAdmin()) {
            return null;
        }

        return $user->visibleGroupsQuery()
            ->orderBy('title')
            ->orderBy('id')
            ->get(['id', 'title', 'issue_prefix'])
            ->map(fn ($g) => ['id' => $g->id, 'title' => $g->title, 'prefix' => $g->issue_prefix ? strtoupper($g->issue_prefix) : null])
            ->all();
    }
}
