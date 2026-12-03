<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Presenters\ExceptionPresenter;
use App\Http\Presenters\ProjectPresenter;
use App\Models\ExceptionRecord;
use App\Models\ExceptionStatusEvent;
use App\Models\Project;
use App\Support\ExceptionFilters;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ExceptionController extends Controller
{
    public function index(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'kind' => ['nullable', 'in:'.implode(',', ExceptionFilters::KINDS)],
            'status' => ['nullable', 'in:'.implode(',', ExceptionFilters::STATUSES)],
        ], [], [
            'date_from' => 'date from',
            'date_to' => 'date to',
        ]);

        $filters = ExceptionFilters::fromRequest($request);
        $request->session()->put(ExceptionFilters::sessionKey($project->id), $filters->toQuery());

        $exceptions = ExceptionFilters::order($filters->apply($project->exceptions()->getQuery()))
            ->paginate(25)
            ->withQueryString();

        // How many times each error on this page has been seen overall.
        $seen = $project->exceptions()
            ->whereIn('fingerprint', $exceptions->pluck('fingerprint')->filter()->unique())
            ->selectRaw('fingerprint, COUNT(*) as total')
            ->groupBy('fingerprint')
            ->pluck('total', 'fingerprint');

        $countsByStatus = $filters->apply($project->exceptions()->getQuery(), withStatus: false)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = ['ALL' => (int) $countsByStatus->sum()];
        foreach (ExceptionRecord::statuses() as $status) {
            $counts[$status] = (int) ($countsByStatus[$status] ?? 0);
        }

        $sameAs = $filters->fingerprint
            ? $project->exceptions()->where('fingerprint', $filters->fingerprint)->latest('created_at')->first()
            : null;

        return Inertia::render('projects/exceptions/index', [
            'project' => ProjectPresenter::header($project, $request->user()),
            'exceptions' => [
                'data' => $exceptions->getCollection()
                    ->map(fn (ExceptionRecord $e) => ExceptionPresenter::row($e, (int) ($seen[$e->fingerprint] ?? 1)))
                    ->all(),
                'from' => $exceptions->firstItem(),
                'to' => $exceptions->lastItem(),
                'total' => $exceptions->total(),
                'current_page' => $exceptions->currentPage(),
                'last_page' => $exceptions->lastPage(),
                'links' => $exceptions->linkCollection()->all(),
            ],
            'counts' => $counts,
            'filters' => $filters->toArray(),
            'sameAs' => $sameAs?->issue_code,
        ]);
    }

    public function show(Request $request, Project $project, ExceptionRecord $exception): Response
    {
        Gate::authorize('view', $project);
        abort_if($exception->project_id !== $project->id, 404);

        // Where it sits in the list the user came from, before opening it moves it from OPEN to READ.
        $filters = $this->rememberedFilters($request, $project);
        $neighbours = $this->neighbours($project, $exception, $filters);

        if ($exception->status === ExceptionRecord::STATUS_OPEN) {
            $exception->markAs(ExceptionRecord::STATUS_READ, $request->user(), null, true, ExceptionStatusEvent::SOURCE_VIEW);
        }

        // Loaded after the automatic OPEN → READ transition so the history includes it.
        $exception->load(['statusEvents.user', 'project']);

        $similar = $exception->fingerprint
            ? $project->exceptions()->where('fingerprint', $exception->fingerprint)
            : $project->exceptions()->where('exception', $exception->exception);

        $stats = (clone $similar)
            ->selectRaw('COUNT(*) as total, MIN(created_at) as first_seen, MAX(created_at) as last_seen')
            ->first();

        $occurrences = (clone $similar)
            ->whereKeyNot($exception->id)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get(['id', 'project_id', 'status', 'created_at', 'issue_prefix', 'issue_number']);

        return Inertia::render('projects/exceptions/show', [
            'project' => ProjectPresenter::header($project, $request->user()),
            'exception' => ExceptionPresenter::detail($exception),
            'history' => ExceptionPresenter::history($exception),
            'occurrences' => $occurrences->map(fn (ExceptionRecord $o) => [
                'id' => $o->id,
                'issue_code' => $o->issue_code,
                'status' => $o->status,
                'created_at' => $o->created_at?->toIso8601String(),
            ])->all(),
            'similar' => [
                'total' => (int) ($stats->total ?? 1),
                'first_seen' => ($stats?->first_seen ? Carbon::parse($stats->first_seen) : $exception->created_at)->toIso8601String(),
                'last_seen' => ($stats?->last_seen ? Carbon::parse($stats->last_seen) : $exception->created_at)->toIso8601String(),
            ],
            'list' => [
                'query' => $filters->toQuery(),
                'status' => $filters->status,
                'narrowed' => $filters->isNarrowed(),
                'newer' => $neighbours['newer'] ? ['id' => $neighbours['newer']->id, 'issue_code' => $neighbours['newer']->issue_code] : null,
                'older' => $neighbours['older'] ? ['id' => $neighbours['older']->id, 'issue_code' => $neighbours['older']->issue_code] : null,
                'position' => $neighbours['position'],
                'total' => $neighbours['total'],
            ],
        ]);
    }

    public function markAs(Request $request, Project $project, ExceptionRecord $exception): RedirectResponse
    {
        Gate::authorize('view', $project);
        abort_if($exception->project_id !== $project->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', ExceptionRecord::statuses())],
            'comment' => ['nullable', 'string', 'max:10000'],
            'next' => ['sometimes', 'boolean'],
        ]);

        $changed = $exception->markAs($validated['status'], $request->user(), $validated['comment'] ?? null, true, ExceptionStatusEvent::SOURCE_PANEL);

        if ($request->boolean('next')) {
            $filters = $this->rememberedFilters($request, $project);
            $neighbours = $this->neighbours($project, $exception, $filters);
            $target = $neighbours['older'] ?? $neighbours['newer'];
            $message = $changed ? "{$exception->issue_code} set to {$validated['status']}." : null;

            return $target
                ? redirect()->route('panel.projects.exceptions.show', [$project, $target])->with('success', $message ?? 'Moved to the next issue.')
                : redirect()->route('panel.projects.exceptions.index', [$project, ...$filters->toQuery()])
                    ->with('success', ($message ? $message.' ' : '').'That was the last issue in this list.');
        }

        if (! $changed) {
            return back()->with('error', 'The exception is already in this state.');
        }

        return back()->with('success', "{$exception->issue_code} set to {$validated['status']}.");
    }

    public function bulkAction(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('view', $project);

        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['uuid'],
            'action' => ['required', 'in:OPEN,READ,FIXED,DONE,delete'],
            'comment' => ['nullable', 'string', 'max:10000'],
        ]);

        $query = $project->exceptions()->whereIn('id', $data['ids']);
        $affected = 0;

        if ($data['action'] === 'delete') {
            $affected = $query->delete();
            if ($affected > 0) {
                Project::decrementTotalExceptionsBy($project->id, (int) $affected);
                Project::syncLastErrorAtFromExceptions($project->id);
            }
        } else {
            foreach ($query->cursor() as $exception) {
                if ($exception->markAs($data['action'], $request->user(), $data['comment'] ?? null, true, ExceptionStatusEvent::SOURCE_BULK)) {
                    $affected++;
                }
            }
        }

        $label = $data['action'] === 'delete' ? 'deleted' : 'set to '.$data['action'];

        return back()->with('success', trans_choice('{0} No exceptions changed.|{1} 1 exception :label.|[2,*] :count exceptions :label.', $affected, ['label' => $label]));
    }

    public function togglePublish(Project $project, ExceptionRecord $exception): RedirectResponse
    {
        Gate::authorize('view', $project);
        abort_if($exception->project_id !== $project->id, 404);

        if ($exception->isPublished()) {
            $exception->unpublish();

            return back()->with('success', 'The share link is off: the exception is private again.');
        }

        $exception->publish();

        return back()->with('success', 'Share link created: anyone with it can read this exception.');
    }

    public function publicView(string $hash): Response
    {
        $exception = ExceptionRecord::query()->where('publish_hash', $hash)->with('project')->firstOrFail();

        return Inertia::render('public/exception', [
            'project' => ['title' => $exception->project?->title],
            'exception' => ExceptionPresenter::detail($exception, public: true),
        ]);
    }

    private function rememberedFilters(Request $request, Project $project): ExceptionFilters
    {
        return ExceptionFilters::fromArray(
            (array) $request->session()->get(ExceptionFilters::sessionKey($project->id), [])
        );
    }

    /**
     * Newer / older exceptions in the last list the user looked at, plus the position in it.
     *
     * @return array{newer: ?ExceptionRecord, older: ?ExceptionRecord, position: ?int, total: int}
     */
    private function neighbours(Project $project, ExceptionRecord $exception, ExceptionFilters $filters): array
    {
        $base = fn (): Builder => $filters->apply($project->exceptions()->getQuery());
        $at = $exception->created_at;

        $after = fn (Builder $q) => $q->where(fn ($q) => $q->where('created_at', '>', $at)
            ->orWhere(fn ($q) => $q->where('created_at', $at)->where('id', '>', $exception->id)));
        $before = fn (Builder $q) => $q->where(fn ($q) => $q->where('created_at', '<', $at)
            ->orWhere(fn ($q) => $q->where('created_at', $at)->where('id', '<', $exception->id)));

        $total = $base()->count();
        $inList = $base()->whereKey($exception->id)->exists();

        return [
            'newer' => ExceptionFilters::order($after($base()), 'asc')->first(['id', 'issue_prefix', 'issue_number']),
            'older' => ExceptionFilters::order($before($base()))->first(['id', 'issue_prefix', 'issue_number']),
            'position' => $inList ? $after($base())->count() + 1 : null,
            'total' => $total,
        ];
    }
}
