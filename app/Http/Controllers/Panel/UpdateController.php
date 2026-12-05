<?php

namespace App\Http\Controllers\Panel;

use App\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Updates\UpdateFailed;
use App\Updates\Updater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration → Updates: the installed release, the channel, the nightly update,
 * and an update now. The scheduler runs what is asked here (app:update pending).
 */
class UpdateController extends Controller
{
    public function __construct(private readonly Updater $updater) {}

    public function index(): Response
    {
        $state = $this->updater->state();
        $channel = $this->updater->channel();
        $installed = $state['current'] ?? $this->updater->installed();
        $newest = $channel === 'beta' ? ($state['main'] ?? null) : ($state['latest'] ?? null);
        $last = isset($state['status']) && $state['status'] !== 'running' ? $state : null;

        return Inertia::render('updates', [
            'version' => $this->updater->version(),
            'installed' => ['build' => $installed, 'url' => $this->updater->releaseUrl($installed)],
            'newest' => $newest ? ['build' => $newest, 'url' => $this->updater->releaseUrl($newest)] : null,
            'available' => $this->updater->available(),
            'waiting' => $this->updater->waiting(),
            'checkedAt' => $state['checked_at'] ?? null,
            'channel' => $channel,
            'automatic' => $this->updater->automatic(),
            'time' => config('updates.time'),
            'enabled' => (bool) config('updates.enabled'),
            'managed' => $this->updater->managed(),
            'schedulerRunning' => $this->updater->schedulerRunning(),
            'busy' => $this->updater->running() || $this->updater->requested(),
            'running' => $this->updater->running(),
            'message' => $state['message'] ?? null,
            'last' => $last ? [
                'status' => $last['status'],
                'message' => $last['message'] ?? null,
                'finished_at' => $last['finished_at'] ?? null,
                'automatic' => (bool) ($last['triggered_automatically'] ?? false),
                'log' => array_values($last['log'] ?? []),
            ] : null,
        ]);
    }

    /** What the page follows while an update is asked for or running. */
    public function status(): JsonResponse
    {
        $state = $this->updater->state();

        return response()->json([
            'busy' => $this->updater->running() || $this->updater->requested(),
            'status' => $state['status'] ?? null,
            'message' => $state['message'] ?? null,
        ]);
    }

    public function check(): RedirectResponse
    {
        try {
            $this->updater->check();
        } catch (UpdateFailed $e) {
            return back()->with('error', $e->getMessage());
        }

        $available = $this->updater->available();

        return back()->with('success', $available ? "{$available} is available." : 'Boogle is on the newest build of its channel.');
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($this->updater->managed(), 404);

        if ($this->updater->running() || $this->updater->requested()) {
            return back()->with('error', 'An update is already under way.');
        }

        $this->updater->request($request->boolean('force'), $request->user()->email);
        Audit::action('updates.requested', null, ['force' => $request->boolean('force')]);

        return back()->with('success', 'The update starts within a minute.');
    }

    public function channel(Request $request): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', 'in:stable,beta']]);
        $this->updater->setChannel($data['channel']);
        Audit::action('updates.channel-changed', null, ['channel' => $this->updater->channel()]);

        return back()->with('success', $data['channel'] === 'beta' ? 'Boogle now follows the main branch.' : 'Boogle now follows the release tags.');
    }

    public function automatic(Request $request): RedirectResponse
    {
        $this->updater->setAutomatic($request->boolean('auto'));
        Audit::action('updates.automatic-changed', null, ['automatic' => $this->updater->automatic()]);

        return back()->with('success', $this->updater->automatic() ? 'Automatic updates are on.' : 'Automatic updates are off.');
    }
}
