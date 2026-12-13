<?php

namespace App\Mcp;

use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Models\User;
use App\Support\TokenAccess;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Who is calling the MCP server and what they reach: the projects of the token's owner, narrowed
 * by the token (a token can be limited to one project) and by the endpoint (/mcp/projects/{id}
 * is bound to that project). Every tool goes through here, so none can read past it.
 */
final class McpScope
{
    private ?Project $bound = null;

    /**
     * Bind this request to one project: the tools then work on it without being told which.
     * Null unbinds it again.
     */
    public function bind(?Project $project): void
    {
        $this->bound = $project;
    }

    public function bound(): ?Project
    {
        return $this->bound;
    }

    public function user(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            throw new AuthenticationException('Authentication required: send a personal access token of Boogle as a Bearer token.');
        }

        return $user;
    }

    /**
     * The projects this request may read.
     *
     * @return Builder<Project>
     */
    public function projects(): Builder
    {
        $user = $this->user();
        $limited = TokenAccess::projectIds($user->currentAccessToken());

        return $user->accessibleProjectsQuery()
            ->when($limited !== null, fn (Builder $query) => $query->whereIn('projects.id', $limited))
            ->when($this->bound, fn (Builder $query) => $query->where('projects.id', $this->bound->id));
    }

    public function canReach(Project $project): bool
    {
        return $this->projects()->where('projects.id', $project->id)->exists();
    }

    /**
     * The project a tool was asked about: the bound one, the one named (its id, or its exact
     * title or host), or the only one there is.
     */
    public function project(mixed $reference = null): Project
    {
        $reference = is_string($reference) ? trim($reference) : '';

        if ($this->bound) {
            if ($reference !== '' && ! $this->matches($this->bound, $reference)) {
                throw ValidationException::withMessages([
                    'project' => "This connection is bound to the project \"{$this->bound->title}\": leave `project` out, or connect to another endpoint for a different project.",
                ]);
            }

            return $this->bound;
        }

        if ($reference === '') {
            $projects = $this->projects()->limit(2)->get();

            if ($projects->count() === 1) {
                return $projects->first();
            }

            throw ValidationException::withMessages([
                'project' => $projects->isEmpty()
                    ? 'This token reaches no project.'
                    : 'Say which project: pass `project` with an id from list-projects.',
            ]);
        }

        $project = Str::isUuid($reference)
            ? $this->projects()->whereKey($reference)->first()
            : $this->byName($reference);

        if (! $project) {
            throw ValidationException::withMessages([
                'project' => "No project \"{$reference}\" within reach of this token. Call list-projects and pass one of its ids.",
            ]);
        }

        return $project;
    }

    /**
     * An exception of a project, by id or by issue code (#BUG42, bug42, OUT3).
     */
    public function issue(Project $project, mixed $reference): ExceptionRecord
    {
        $reference = is_string($reference) || is_int($reference) ? trim((string) $reference) : '';
        $query = $project->exceptions();

        $issue = match (true) {
            Str::isUuid($reference) => $query->whereKey($reference)->first(),
            preg_match('/^#?([A-Za-z0-9]*[A-Za-z])[-\s]?(\d+)$/', $reference, $m) === 1 => $query
                ->where('issue_prefix', strtoupper($m[1]))
                ->where('issue_number', (int) $m[2])
                ->first(),
            default => null,
        };

        if (! $issue) {
            throw ValidationException::withMessages([
                'issue' => $reference === ''
                    ? 'Say which issue: pass `issue` with a code such as #BUG42 or an id from list-issues.'
                    : "No issue \"{$reference}\" in the project \"{$project->title}\". Use a code such as #BUG42 or an id from list-issues.",
            ]);
        }

        return $issue->setRelation('project', $project);
    }

    /**
     * An exception when the project was not named: found by its id, or by its code when only one
     * project within reach has it.
     */
    public function locate(mixed $project, mixed $issue): ExceptionRecord
    {
        $named = is_string($project) && trim($project) !== '';
        $reference = is_string($issue) || is_int($issue) ? trim((string) $issue) : '';

        if ($named || $this->bound || $reference === '' || $this->projects()->count() <= 1) {
            return $this->issue($this->project($project), $issue);
        }

        $query = ExceptionRecord::query()->whereIn('project_id', $this->projects()->select('projects.id'));

        $matches = match (true) {
            Str::isUuid($reference) => $query->whereKey($reference)->limit(2)->get(),
            preg_match('/^#?([A-Za-z0-9]*[A-Za-z])[-\s]?(\d+)$/', $reference, $m) === 1 => $query
                ->where('issue_prefix', strtoupper($m[1]))
                ->where('issue_number', (int) $m[2])
                ->limit(2)
                ->get(),
            default => collect(),
        };

        if ($matches->count() !== 1) {
            throw ValidationException::withMessages([
                'issue' => $matches->isEmpty()
                    ? "No issue \"{$reference}\" within reach of this token. Use a code such as #BUG42 or an id from list-issues."
                    : "More than one project has an issue \"{$reference}\": pass `project` too.",
            ]);
        }

        return $matches->first()->load('project');
    }

    private function matches(Project $project, string $reference): bool
    {
        return $project->id === $reference
            || mb_strtolower($project->title) === mb_strtolower($reference)
            || ($project->url && mb_strtolower((string) parse_url($project->url, PHP_URL_HOST)) === mb_strtolower($reference));
    }

    private function byName(string $reference): ?Project
    {
        $matches = $this->projects()->get()->filter(fn (Project $project): bool => $this->matches($project, $reference));

        return $matches->count() === 1 ? $matches->first() : null;
    }
}
