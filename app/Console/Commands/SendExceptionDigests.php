<?php

namespace App\Console\Commands;

use App\Models\ExceptionNotificationState;
use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Notifications\ExceptionDigest;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Every minute: one email per error and person, at most once per snooze window, with how many
 * times the error came back since the last one. Only errors seen recently are looked at, so
 * the work does not grow with the history.
 */
class SendExceptionDigests extends Command
{
    protected $signature = 'exceptions:send-digests';

    protected $description = 'Send digest notifications for new and repeated exceptions';

    /** Errors older than the longest snooze plus this margin were digested already. */
    private const MARGIN_MINUTES = 60;

    public function handle(): int
    {
        $since = now()->subMinutes(1440 + self::MARGIN_MINUTES);

        $projectIds = ExceptionRecord::query()
            ->where('created_at', '>=', $since)
            ->where('exception', '!=', 'ProjectOfflineException')
            ->distinct()
            ->pluck('project_id');

        Project::query()
            ->whereIn('id', $projectIds)
            ->with(['users:id,name,email,settings', 'group.user', 'group.assignedUsers'])
            ->each(fn (Project $project) => $this->digestProject($project));

        return self::SUCCESS;
    }

    private function digestProject(Project $project): void
    {
        $recipients = $project->notifiableUsers()->filter(fn ($user) => $user->wantsMail());

        if ($recipients->isEmpty()) {
            return;
        }

        $longestSnooze = (int) $recipients->max(fn ($user) => max(1, (int) $user->notificationSettings()['snooze_minutes']));

        // Errors with occurrences in the window, newest occurrence first.
        $recent = ExceptionRecord::query()
            ->where('project_id', $project->id)
            ->whereNotNull('fingerprint')
            ->where('exception', '!=', 'ProjectOfflineException')
            ->where('created_at', '>=', now()->subMinutes($longestSnooze + self::MARGIN_MINUTES))
            ->selectRaw('fingerprint, MAX(created_at) as last_at')
            ->groupBy('fingerprint')
            ->pluck('last_at', 'fingerprint');

        if ($recent->isEmpty()) {
            return;
        }

        $states = ExceptionNotificationState::query()
            ->where('project_id', $project->id)
            ->whereIn('user_id', $recipients->pluck('id'))
            ->whereIn('fingerprint', $recent->keys())
            ->get()
            ->keyBy(fn (ExceptionNotificationState $state) => $state->user_id.'|'.$state->fingerprint);

        foreach ($recipients as $user) {
            $snooze = max(1, (int) $user->notificationSettings()['snooze_minutes']);

            foreach ($recent as $fingerprint => $lastAt) {
                $state = $states->get($user->id.'|'.$fingerprint);
                $notifiedAt = $state?->last_notified_at;

                if ($notifiedAt && now()->lt($notifiedAt->copy()->addMinutes($snooze))) {
                    continue;
                }

                $since = $notifiedAt ?? now()->subMinutes($snooze);
                if (Carbon::parse($lastAt)->lte($since)) {
                    continue;
                }

                $occurrences = ExceptionRecord::query()
                    ->where('project_id', $project->id)
                    ->where('fingerprint', $fingerprint)
                    ->where('created_at', $notifiedAt ? '>' : '>=', $since)
                    ->count();

                if ($occurrences === 0) {
                    continue;
                }

                $latest = ExceptionRecord::query()
                    ->where('project_id', $project->id)
                    ->where('fingerprint', $fingerprint)
                    ->latest('created_at')
                    ->first();

                $user->notify(new ExceptionDigest($project, $latest, $occurrences));

                ExceptionNotificationState::query()->updateOrCreate(
                    ['user_id' => $user->id, 'project_id' => $project->id, 'fingerprint' => $fingerprint],
                    ['last_notified_at' => now()],
                );
            }
        }
    }
}
