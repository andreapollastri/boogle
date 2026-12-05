<?php

use App\Models\AuditLog;
use Illuminate\Support\Facades\Schedule;

Schedule::command('exceptions:send-digests')->everyMinute()->withoutOverlapping(10);
Schedule::command('projects:check-uptime')->everyMinute()->withoutOverlapping(5);
Schedule::command('exceptions:prune-old')->dailyAt('04:00')->withoutOverlapping();

// Updates: the one an administrator asked for starts within a minute; the nightly one
// runs while automatic updates are on (app:update, Administration → Updates).
Schedule::command('app:update pending')->everyMinute()->runInBackground();
Schedule::command('app:update apply --auto')->dailyAt(config('updates.time'))->runInBackground();

// The audit log keeps entries for AUDIT_RETENTION_DAYS (365 by default): older ones go every night.
Schedule::command('model:prune', ['--model' => [AuditLog::class]])->dailyAt('03:30');
