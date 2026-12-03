<?php

namespace Tests\Feature;

use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Models\ProjectGroup;
use App\Models\UptimeCheck;
use App\Models\User;
use App\Notifications\ExceptionDigest;
use App\Notifications\ProjectOfflineAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_members_hear_about_outages_too(): void
    {
        Notification::fake();
        Http::fake(['*' => Http::response('', 500)]);

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $muted = User::factory()->create(['settings' => ['notifications' => ['mail' => false, 'snooze_minutes' => 15]]]);
        $group = ProjectGroup::factory()->create(['user_id' => $owner->id]);
        $group->assignedUsers()->attach([$member->id, $muted->id]);
        Project::factory()->create(['group_id' => $group->id]);

        $this->artisan('projects:check-uptime')->assertSuccessful();

        Notification::assertSentTo([$owner, $member], ProjectOfflineAlert::class);
        Notification::assertNotSentTo($muted, ProjectOfflineAlert::class);
    }

    public function test_a_failure_is_confirmed_before_it_opens_an_outage(): void
    {
        Notification::fake();
        $calls = 0;
        Http::fake(['*' => function () use (&$calls) {
            return ++$calls === 1 ? Http::response('', 502) : Http::response('ok', 200);
        }]);
        $project = Project::factory()->create();

        $this->artisan('projects:check-uptime')->assertSuccessful();

        $this->assertSame(2, $calls);
        $this->assertSame(0, ExceptionRecord::count());
        $this->assertTrue(UptimeCheck::where('project_id', $project->id)->sole()->success);
    }

    public function test_digests_summarise_repeated_errors_once_per_window(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['settings' => ['notifications' => ['mail' => true, 'snooze_minutes' => 30]]]);
        $project = Project::factory()->create();
        $project->users()->attach($owner->id, ['is_owner' => true]);
        $fingerprint = str_repeat('b', 64);
        ExceptionRecord::factory()->for($project)->count(3)->create(['fingerprint' => $fingerprint, 'created_at' => now()->subMinutes(5)]);
        // An old error, digested long ago, is not looked at again.
        ExceptionRecord::factory()->for($project)->create(['fingerprint' => str_repeat('c', 64), 'created_at' => now()->subDays(3)]);

        $this->artisan('exceptions:send-digests')->assertSuccessful();

        Notification::assertSentToTimes($owner, ExceptionDigest::class, 1);
        $this->assertDatabaseHas('exception_notification_states', ['user_id' => $owner->id, 'fingerprint' => $fingerprint]);

        // Within the snooze window: nothing new is sent.
        $this->travel(1)->minutes();
        ExceptionRecord::factory()->for($project)->create(['fingerprint' => $fingerprint, 'created_at' => now()]);
        $this->artisan('exceptions:send-digests')->assertSuccessful();
        Notification::assertSentToTimes($owner, ExceptionDigest::class, 1);

        // After it: one digest with what came in meanwhile.
        $this->travel(30)->minutes();
        $this->artisan('exceptions:send-digests')->assertSuccessful();
        Notification::assertSentToTimes($owner, ExceptionDigest::class, 2);
    }

    public function test_retention_follows_the_configuration(): void
    {
        config(['boogle.retention.exceptions_months' => 6, 'boogle.retention.outages_days' => 10, 'boogle.retention.uptime_days' => 5]);
        $project = Project::factory()->create(['total_exceptions' => 3]);
        ExceptionRecord::factory()->for($project)->create(['created_at' => now()->subMonths(7)]);
        ExceptionRecord::factory()->for($project)->outage()->create(['created_at' => now()->subDays(11)]);
        $kept = ExceptionRecord::factory()->for($project)->create(['created_at' => now()->subMonths(2)]);
        UptimeCheck::create(['project_id' => $project->id, 'success' => true, 'response_time_ms' => 80, 'checked_at' => now()->subDays(6)]);
        UptimeCheck::create(['project_id' => $project->id, 'success' => true, 'response_time_ms' => 80, 'checked_at' => now()->subDays(1)]);

        $this->artisan('exceptions:prune-old')->assertSuccessful();

        $this->assertSame([$kept->id], ExceptionRecord::pluck('id')->all());
        $this->assertSame(1, $project->fresh()->total_exceptions);
        $this->assertSame(1, UptimeCheck::count());
    }

    public function test_ingestion_is_rate_limited_per_project(): void
    {
        config(['boogle.ingest.per_minute' => 2]);
        $project = Project::factory()->create();
        $payload = ['key' => $project->key, 'token' => $project->api_token, 'exception' => ['exception' => 'RuntimeException', 'error' => 'boom']];

        $this->postJson('/api/log', $payload)->assertOk();
        $this->postJson('/api/log', $payload)->assertOk();
        $this->postJson('/api/log', $payload)->assertTooManyRequests();

        $this->assertSame(2, ExceptionRecord::count());
    }
}
