<?php

namespace App\Http\Controllers\Panel;

use App\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectGroup;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::query()
            ->withCount(['projects', 'assignedGroups'])
            ->withExists(['passkeys', 'ssoIdentities'])
            ->orderByDesc('is_admin')
            ->orderBy('name')
            ->get();

        return Inertia::render('users/index', [
            'users' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'is_admin' => $u->isAdmin(),
                'two_factor' => $u->hasTwoFactorEnabled() || $u->usesEmailCodes() || $u->passkeys_exists,
                'sso' => (bool) $u->sso_identities_exists,
                'projects_count' => (int) $u->projects_count,
                'groups_count' => (int) $u->assigned_groups_count,
                'is_me' => $u->id === $request->user()->id,
                'created_at' => $u->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('users/form', [
            'user' => null,
            'proposedPassword' => Str::password(16, letters: true, numbers: true, symbols: true, spaces: false),
            ...$this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults(), 'confirmed'],
            'role' => ['required', 'in:admin,basic'],
            'project_ids' => ['array'],
            'project_ids.*' => ['uuid', 'exists:projects,id'],
            'group_ids' => ['array'],
            'group_ids.*' => ['uuid', 'exists:project_groups,id'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_admin' => $data['role'] === 'admin',
        ]);

        $this->assign($user, $data);

        return redirect()->route('panel.users.index')->with('success', "{$user->name} can now sign in.");
    }

    public function edit(User $user): Response
    {
        $user->load('projects:id', 'assignedGroups:id');

        return Inertia::render('users/form', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->isAdmin() ? 'admin' : 'basic',
                'project_ids' => $user->projects->pluck('id')->all(),
                'group_ids' => $user->assignedGroups->pluck('id')->all(),
                'two_factor' => $user->hasSecondFactor(),
            ],
            'proposedPassword' => null,
            ...$this->options(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:admin,basic'],
            'project_ids' => ['sometimes', 'array'],
            'project_ids.*' => ['uuid', 'exists:projects,id'],
            'group_ids' => ['sometimes', 'array'],
            'group_ids.*' => ['uuid', 'exists:project_groups,id'],
        ]);

        if ($request->user()->id === $user->id && $data['role'] !== 'admin') {
            return back()->with('error', 'You cannot remove your own admin role.');
        }

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'is_admin' => $data['role'] === 'admin',
        ]);

        if ($request->has('project_ids') || $request->has('group_ids')) {
            $this->assign($user, $data);
        }

        return redirect()->route('panel.users.index')->with('success', "{$user->name} saved.");
    }

    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'google2fa_secret' => null,
            'google2fa_enabled_at' => null,
            'google2fa_recovery_codes' => null,
            'email_two_factor_at' => null,
        ])->save();
        $passkeys = $user->passkeys()->delete();

        Audit::action('users.second-factor-reset', $user, ['passkeys_removed' => $passkeys]);

        return back()->with('success', "Second factors turned off for {$user->name} (authenticator app, passkeys, codes by email): they sign in with the password alone until they set one up again.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->projects()->detach();
        $user->assignedGroups()->detach();
        $user->tokens()->delete();
        $user->delete();

        return redirect()->route('panel.users.index')->with('success', "{$user->name} was deleted.");
    }

    /**
     * Projects keep their owner flag: an owner stays the owner.
     *
     * @param  array<string, mixed>  $data
     */
    private function assign(User $user, array $data): void
    {
        $owned = $user->ownedProjects()->pluck('projects.id')->all();
        $projectIds = collect($data['project_ids'] ?? [])->merge($owned)->unique()->values();

        $user->projects()->sync($projectIds->mapWithKeys(fn (string $id) => [$id => ['is_owner' => in_array($id, $owned, true)]])->all());
        $user->assignedGroups()->sync($data['group_ids'] ?? []);
    }

    /**
     * @return array{projects: list<array<string, mixed>>, groups: list<array<string, mixed>>}
     */
    private function options(): array
    {
        return [
            'projects' => Project::query()->with('group:id,title')->orderBy('title')->get(['id', 'title', 'group_id'])
                ->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'group' => $p->group?->title])->all(),
            'groups' => ProjectGroup::query()->withCount('projects')->orderBy('title')->get(['id', 'title'])
                ->map(fn ($g) => ['id' => $g->id, 'title' => $g->title, 'projects_count' => (int) $g->projects_count])->all(),
        ];
    }
}
