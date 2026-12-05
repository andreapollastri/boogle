<?php

namespace Tests\Feature;

use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Models\UptimeCheck;
use App\Models\User;
use App\Notifications\ProjectOfflineAlert;
use App\Notifications\ProjectOnlineAlert;
use App\Support\UptimeOverview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UptimeCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_outage_is_opened_and_closed_automatically(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $project = Project::factory()->create(['url' => 'https://shop.example.com', 'uptime_url' => 'https://shop.example.com/up']);
        $project->users()->attach($owner->id, ['is_owner' => true]);

        $status = 503;
        Http::fake(['shop.example.com/*' => function () use (&$status) {
            return Http::response('', $status);
        }]);
        $this->artisan('projects:check-uptime')->assertSuccessful();

        $outage = ExceptionRecord::where('exception', 'ProjectOfflineException')->firstOrFail();
        $this->assertSame('#OUT1', $outage->issue_code);
        $this->assertSame('OPEN', $outage->status);
        $this->assertStringContainsString('503', $outage->error);
        $this->assertSame('offline', $project->fresh()->healthStatus());
        Notification::assertSentTo($owner, ProjectOfflineAlert::class);

        // A second failing check does not open a duplicate.
        $this->artisan('projects:check-uptime')->assertSuccessful();
        $this->assertSame(1, ExceptionRecord::count());

        $status = 200;
        $this->artisan('projects:check-uptime')->assertSuccessful();

        $outage->refresh();
        $this->assertSame('DONE', $outage->status);
        $this->assertArrayHasKey('recovered_at', $outage->additional);
        $this->assertSame('online', $project->fresh()->healthStatus());
        $this->assertDatabaseHas('exception_status_events', ['exception_id' => $outage->id, 'to_status' => 'DONE', 'source' => 'system']);
        Notification::assertSentTo($owner, ProjectOnlineAlert::class);
        $this->assertSame(3, $project->uptimeChecks()->count());
    }

    /**
     * The overview counts the checks that succeeded with SQL that every database accepts: on PostgreSQL `success` is a
     * real boolean, and comparing it with 1 failed the project page (#4).
     */
    public function test_the_uptime_overview_counts_only_the_checks_that_succeeded(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        $project = Project::factory()->create(['url' => 'https://shop.example.com']);
        $checks = [[true, 100], [true, 300], [false, 900], [true, 200]];

        foreach ($checks as $i => [$success, $ms]) {
            UptimeCheck::query()->create([
                'project_id' => $project->id,
                'success' => $success,
                'response_time_ms' => $ms,
                'http_status' => $success ? 200 : 503,
                'checked_at' => now()->subMinutes(10 + $i),
            ]);
        }

        $overview = UptimeOverview::for($project);

        $this->assertSame(75.0, (float) $overview['uptime_30d']);
        $this->assertSame(200, $overview['avg_ms_30d']);

        $today = collect($overview['days'])->firstWhere('date', now()->toDateString());
        $this->assertSame(4, $today['checks']);
        $this->assertSame(75.0, (float) $today['uptime']);
        $this->assertSame(200, $today['avg_ms']);
    }

    public function test_projects_without_uptime_are_not_pinged(): void
    {
        Http::fake();
        Project::factory()->withoutUptime()->create();

        $this->artisan('projects:check-uptime')->assertSuccessful();

        Http::assertNothingSent();
    }
}
