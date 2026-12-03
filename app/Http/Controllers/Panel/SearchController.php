<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Presenters\ExceptionPresenter;
use App\Http\Presenters\ProjectPresenter;
use App\Models\ExceptionRecord;
use App\Support\ExceptionFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    /**
     * Search across every project the user can access. An issue code with a single match
     * (e.g. "#SHOP42") jumps straight to the exception.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $term = trim($request->string('q')->toString());
        $user = $request->user();

        if ($term === '') {
            return Inertia::render('search', ['term' => '', 'projects' => [], 'exceptions' => null]);
        }

        $exceptions = ExceptionFilters::applySearch(
            ExceptionRecord::query()->whereIn('project_id', $user->accessibleProjectsQuery()->select('projects.id')),
            $term
        )
            ->with('project:id,title')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $isIssueCode = (bool) preg_match('/^#?[A-Za-z0-9]*[A-Za-z]\d+$/', $term);
        if ($isIssueCode && $exceptions->total() === 1) {
            $match = $exceptions->first();

            return redirect()->route('panel.projects.exceptions.show', [$match->project_id, $match->id]);
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
        $projects = $user->accessibleProjectsQuery()
            ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('url', 'like', $like))
            ->withHealth()
            ->with('group:id,title')
            ->orderBy('title')
            ->limit(10)
            ->get();

        return Inertia::render('search', [
            'term' => $term,
            'projects' => $projects->map(fn ($p) => ProjectPresenter::card($p))->all(),
            'exceptions' => [
                'data' => $exceptions->getCollection()->map(fn ($e) => ExceptionPresenter::row($e))->all(),
                'from' => $exceptions->firstItem(),
                'to' => $exceptions->lastItem(),
                'total' => $exceptions->total(),
                'current_page' => $exceptions->currentPage(),
                'last_page' => $exceptions->lastPage(),
                'links' => $exceptions->linkCollection()->all(),
            ],
        ]);
    }
}
