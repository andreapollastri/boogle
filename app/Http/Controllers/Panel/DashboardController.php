<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Presenters\ExceptionPresenter;
use App\Http\Presenters\ProjectPresenter;
use App\Models\ExceptionRecord;
use App\Support\Activity;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $projects = $user->accessibleProjectsQuery()
            ->withHealth()
            ->with('group:id,title')
            ->orderByDesc('last_error_at')
            ->get();

        $projectIds = $user->accessibleProjectsQuery()->select('projects.id');

        $recent = ExceptionRecord::query()
            ->whereIn('project_id', $projectIds)
            ->with('project:id,title')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $attention = $projects
            ->filter(fn ($p) => $p->is_offline || $p->unresolved_count > 0)
            ->sortByDesc(fn ($p) => [(int) $p->is_offline, $p->open_count, $p->unresolved_count])
            ->values();

        return Inertia::render('dashboard', [
            'stats' => [
                'projects' => $projects->count(),
                'open' => (int) $projects->sum('open_count'),
                'unresolved' => (int) $projects->sum('unresolved_count'),
                'offline' => $projects->where('is_offline', true)->count(),
                'last_24h' => ExceptionRecord::query()
                    ->whereIn('project_id', $projectIds)
                    ->where('created_at', '>=', now()->subDay())
                    ->count(),
            ],
            'activity' => Activity::daily($projectIds, 14),
            'recent' => $recent->map(fn (ExceptionRecord $e) => ExceptionPresenter::row($e))->all(),
            'attention' => $attention->map(fn ($p) => ProjectPresenter::card($p))->all(),
        ]);
    }
}
