<?php

namespace Tests\Feature;

use App\Mcp\McpScope;
use App\Mcp\Prompts\FixIssuePrompt;
use App\Mcp\Prompts\TriagePrompt;
use App\Mcp\Servers\BoogleServer;
use App\Mcp\Tools\GetIssueTool;
use App\Mcp\Tools\IssueHistoryTool;
use App\Mcp\Tools\ListIssuesTool;
use App\Mcp\Tools\ListProjectsTool;
use App\Mcp\Tools\PrepareFixTool;
use App\Mcp\Tools\ProjectOverviewTool;
use App\Mcp\Tools\UpdateIssueStatusTool;
use App\Mcp\Tools\UptimeReportTool;
use App\Models\ExceptionRecord;
use App\Models\ExceptionStatusEvent;
use App\Models\Project;
use App\Models\ProjectGroup;
use App\Models\UptimeCheck;
use App\Models\User;
use App\Support\TokenAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private Project $shop;

    private Project $blog;

    private Project $foreign;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = User::factory()->create(['name' => 'Ada Member']);
        $this->shop = Project::factory()->create(['title' => 'Shop', 'url' => 'https://shop.example.com']);
        $this->blog = Project::factory()->create(['title' => 'Blog', 'url' => 'https://blog.example.com']);
        $this->foreign = Project::factory()->create(['title' => 'Somebody else', 'url' => 'https://else.example.com']);

        $this->shop->users()->attach($this->member->id, ['is_owner' => true]);
        $this->blog->users()->attach($this->member->id, ['is_owner' => false]);
    }

    /**
     * An exception of the shop, thrown in a controller of the application after some vendor frames.
     */
    private function issue(array $attributes = [], ?Project $project = null): ExceptionRecord
    {
        return ExceptionRecord::factory()->for($project ?? $this->shop)->create(array_merge([
            'exception' => 'TypeError',
            'class' => 'TypeError',
            'error' => 'Cannot assign null to property App\\Models\\Order::$total of type int',
            'file' => '/var/www/shop/releases/42/app/Http/Controllers/OrderController.php',
            'line' => 120,
            'fingerprint' => hash('sha256', 'order-total'),
            'method' => 'POST',
            'full_url' => 'https://shop.example.com/orders?coupon=SPRING',
            'issue_number' => 42,
            'executor' => [
                ['file' => '/var/www/shop/releases/42/vendor/laravel/framework/src/Illuminate/Database/Eloquent/Model.php', 'line' => 2300, 'class' => 'Illuminate\\Database\\Eloquent\\Model', 'type' => '->', 'function' => 'setAttribute'],
                ['file' => '/var/www/shop/releases/42/app/Http/Controllers/OrderController.php', 'line' => 120, 'class' => 'App\\Http\\Controllers\\OrderController', 'type' => '->', 'function' => 'store'],
                ['file' => '/var/www/shop/releases/42/vendor/laravel/framework/src/Illuminate/Routing/Controller.php', 'line' => 54, 'class' => 'Illuminate\\Routing\\Controller', 'type' => '->', 'function' => 'callAction'],
            ],
            'http' => [
                'method' => 'POST',
                'url' => 'https://shop.example.com/orders?coupon=SPRING',
                'ip' => '203.0.113.9',
                'user_agent' => 'Mozilla/5.0 (secret-agent)',
                'query' => ['coupon' => 'SPRING'],
                'payload' => ['product_id' => 7, 'quantity' => 2],
                'cookies' => ['shop_session' => 'cookie-value-that-stays-home'],
                'headers' => ['accept' => 'text/html', 'authorization' => 'Bearer header-secret'],
                'session' => ['cart' => 'c-1'],
            ],
            'user' => ['id' => 9, 'email' => 'customer@secret.example'],
            'storage' => ['php' => '8.4.1', 'laravel' => '13.45.0'],
        ], $attributes));
    }

    public function test_the_projects_are_those_the_person_can_open(): void
    {
        $this->issue();

        BoogleServer::actingAs($this->member)->tool(ListProjectsTool::class)
            ->assertOk()
            ->assertStructuredContentPath('count', 2)
            ->assertStructuredContentPath('projects.0.title', 'Blog')
            ->assertStructuredContentPath('projects.1.title', 'Shop')
            ->assertStructuredContentPath('projects.1.open_count', 1)
            ->assertStructuredContentPath('projects.1.mcp_url', url('/mcp/projects/'.$this->shop->id))
            ->assertDontSee('Somebody else')
            ->assertDontSee($this->shop->api_token)
            ->assertDontSee($this->shop->key);

        BoogleServer::actingAs(User::factory()->create(['is_admin' => true]))->tool(ListProjectsTool::class)
            ->assertStructuredContentPath('count', 3);
    }

    public function test_the_members_of_a_group_reach_its_projects(): void
    {
        $colleague = User::factory()->create();
        $group = ProjectGroup::factory()->create(['user_id' => $this->member->id, 'issue_prefix' => 'WEB']);
        $group->assignedUsers()->attach($colleague->id);
        $this->foreign->update(['group_id' => $group->id]);

        BoogleServer::actingAs($colleague)->tool(ListProjectsTool::class)
            ->assertStructuredContentPath('count', 1)
            ->assertStructuredContentPath('projects.0.title', 'Somebody else');
    }

    public function test_a_tool_needs_a_project_within_reach(): void
    {
        $server = BoogleServer::actingAs($this->member);

        $server->tool(ProjectOverviewTool::class)->assertHasErrors(['Say which project']);
        $server->tool(ProjectOverviewTool::class, ['project' => $this->foreign->id])->assertHasErrors(['No project']);
        $server->tool(ProjectOverviewTool::class, ['project' => 'Somebody else'])->assertHasErrors(['No project']);
        $server->tool(ProjectOverviewTool::class, ['project' => 'shop'])->assertOk()->assertStructuredContentPath('project.title', 'Shop');
        $server->tool(ProjectOverviewTool::class, ['project' => 'blog.example.com'])->assertOk()->assertStructuredContentPath('project.title', 'Blog');
    }

    public function test_the_overview_counts_and_ranks_the_errors(): void
    {
        $this->issue(['issue_number' => 40, 'created_at' => now()->subDays(2), 'status' => 'DONE']);
        $this->issue(['issue_number' => 41, 'created_at' => now()->subDay()]);
        $this->issue(['issue_number' => 42]);
        $this->issue(['issue_number' => 43, 'fingerprint' => hash('sha256', 'other'), 'exception' => 'RuntimeException', 'error' => 'Once only']);
        $this->issue(['issue_number' => 44, 'fingerprint' => hash('sha256', 'old'), 'created_at' => now()->subDays(60)]);
        ExceptionRecord::factory()->for($this->shop)->outage()->create(['issue_number' => 1, 'status' => 'DONE', 'fingerprint' => hash('sha256', 'outage')]);
        $this->shop->update(['uptime_enabled' => false]);

        BoogleServer::actingAs($this->member)->tool(ProjectOverviewTool::class, ['project' => $this->shop->id, 'days' => 7])
            ->assertOk()
            ->assertStructuredContentPath('exceptions.by_status.OPEN', 4)
            ->assertStructuredContentPath('exceptions.by_status.DONE', 2)
            ->assertStructuredContentPath('exceptions.in_period', 5)
            ->assertStructuredContentPath('period.days', 7)
            ->assertStructuredContentCount(7, 'activity')
            ->assertStructuredContentCount(2, 'top_errors')
            ->assertStructuredContentPath('top_errors.0.issue_code', '#BUG42')
            ->assertStructuredContentPath('top_errors.0.times_in_period', 3)
            ->assertStructuredContentPath('top_errors.1.times_in_period', 1)
            ->assertStructuredContentPath('uptime.status', 'disabled')
            ->assertStructuredContentMissingPath('uptime.buckets');

        BoogleServer::actingAs($this->member)->tool(ProjectOverviewTool::class, ['project' => $this->shop->id, 'days' => 500])->assertHasErrors();
    }

    public function test_the_uptime_report_has_the_days_and_the_outages(): void
    {
        $this->shop->update(['uptime_enabled' => true]);
        UptimeCheck::query()->create(['project_id' => $this->shop->id, 'checked_at' => now()->subMinutes(2), 'success' => true, 'http_status' => 200, 'response_time_ms' => 120]);
        UptimeCheck::query()->create(['project_id' => $this->shop->id, 'checked_at' => now()->subMinute(), 'success' => false, 'http_status' => 503, 'response_time_ms' => 0]);
        ExceptionRecord::factory()->for($this->shop)->outage()->create([
            'issue_number' => 3,
            'status' => 'DONE',
            'additional' => ['recovered_at' => now()->subHour()->toIso8601String(), 'offline_duration_human' => '4 minutes', 'offline_duration_seconds' => 240],
        ]);

        BoogleServer::actingAs($this->member)->tool(UptimeReportTool::class, ['project' => $this->shop->id])
            ->assertOk()
            ->assertStructuredContentPath('uptime.status', 'online')
            ->assertStructuredContentPath('uptime.uptime_30d', 50)
            ->assertStructuredContentCount(1, 'days')
            ->assertStructuredContentPath('days.0.checks', 2)
            ->assertStructuredContentPath('outages.0.issue_code', '#OUT3')
            ->assertStructuredContentPath('outages.0.duration', '4 minutes');
    }

    public function test_the_issues_are_listed_unresolved_and_grouped_by_default(): void
    {
        $this->issue(['issue_number' => 40, 'created_at' => now()->subDays(2)]);
        $this->issue(['issue_number' => 42]);
        $this->issue(['issue_number' => 43, 'fingerprint' => hash('sha256', 'done'), 'status' => 'DONE', 'error' => 'Closed already']);
        $this->issue(['issue_number' => 7, 'fingerprint' => hash('sha256', 'blog'), 'error' => 'Only on the blog'], $this->blog);
        $this->issue(['issue_number' => 8, 'fingerprint' => hash('sha256', 'else'), 'error' => 'Out of reach'], $this->foreign);
        $server = BoogleServer::actingAs($this->member);

        $server->tool(ListIssuesTool::class, ['project' => $this->shop->id])
            ->assertOk()
            ->assertStructuredContentPath('total', 1)
            ->assertStructuredContentPath('issues.0.issue_code', '#BUG42')
            ->assertStructuredContentPath('issues.0.seen', 2)
            ->assertStructuredContentPath('issues.0.file', 'app/Http/Controllers/OrderController.php')
            ->assertStructuredContentPath('by_status.OPEN', 1)
            ->assertStructuredContentPath('by_status.DONE', 1);

        $server->tool(ListIssuesTool::class, ['project' => $this->shop->id, 'grouped' => false])->assertStructuredContentPath('total', 2);
        $server->tool(ListIssuesTool::class, ['project' => $this->shop->id, 'status' => 'ALL'])->assertStructuredContentPath('total', 2);
        $server->tool(ListIssuesTool::class, ['project' => $this->shop->id, 'status' => 'DONE'])->assertStructuredContentPath('issues.0.issue_code', '#BUG43');
        $server->tool(ListIssuesTool::class, ['project' => $this->shop->id, 'search' => '#bug40', 'grouped' => false])->assertStructuredContentPath('issues.0.issue_code', '#BUG40');
        $server->tool(ListIssuesTool::class, ['project' => $this->shop->id, 'status' => 'NOPE'])->assertHasErrors();

        // Without a project: every project within reach, and nothing past it.
        $server->tool(ListIssuesTool::class)
            ->assertOk()
            ->assertStructuredContentPath('total', 2)
            ->assertSee('Only on the blog')
            ->assertDontSee('Out of reach');
    }

    public function test_an_issue_is_read_with_its_trace_request_and_history_without_personal_data(): void
    {
        $earlier = $this->issue(['issue_number' => 30, 'created_at' => now()->subMonth()]);
        $earlier->markAs('FIXED', $this->member, 'Cast the total before saving (commit abc123).');
        $issue = $this->issue();

        $response = BoogleServer::actingAs($this->member)->tool(GetIssueTool::class, ['project' => $this->shop->id, 'issue' => '#bug42']);

        $response->assertOk()
            ->assertStructuredContentPath('issue.issue_code', '#BUG42')
            ->assertStructuredContentPath('issue.file', 'app/Http/Controllers/OrderController.php')
            ->assertStructuredContentPath('issue.deployed_at', '/var/www/shop/releases/42')
            ->assertStructuredContentPath('issue.culprit.file', 'app/Http/Controllers/OrderController.php')
            ->assertStructuredContentPath('issue.culprit.line', 120)
            ->assertStructuredContentPath('issue.culprit.inside', 'Illuminate\\Routing\\Controller->callAction()')
            ->assertStructuredContentPath('issue.frames.0.vendor', true)
            ->assertStructuredContentPath('issue.frames.0.calls', 'Illuminate\\Database\\Eloquent\\Model->setAttribute()')
            ->assertStructuredContentPath('issue.frames.0.inside', 'App\\Http\\Controllers\\OrderController->store()')
            ->assertStructuredContentPath('issue.request.method', 'POST')
            ->assertStructuredContentPath('issue.request.payload.quantity', 2)
            ->assertStructuredContentPath('issue.request.headers.accept', 'text/html')
            ->assertStructuredContentPath('issue.runtime.php', '8.4.1')
            ->assertStructuredContentPath('seen.total', 2)
            ->assertStructuredContentPath('other_occurrences.0.issue_code', '#BUG30')
            ->assertStructuredContentPath('earlier_fixes.0.note', 'Cast the total before saving (commit abc123).')
            ->assertStructuredContentPath('earlier_fixes.0.by', 'Ada Member')
            ->assertDontSee(['customer@secret.example', '203.0.113.9', 'secret-agent', 'cookie-value-that-stays-home', 'header-secret']);

        // Reading changes nothing.
        $this->assertSame('OPEN', $issue->fresh()->status);

        // By id too, and across projects when the project is not named.
        BoogleServer::actingAs($this->member)->tool(GetIssueTool::class, ['issue' => $issue->id])->assertOk()->assertStructuredContentPath('issue.project.title', 'Shop');
        BoogleServer::actingAs($this->member)->tool(GetIssueTool::class, ['project' => $this->shop->id, 'issue' => '#BUG999'])->assertHasErrors(['No issue']);
        BoogleServer::actingAs($this->member)->tool(GetIssueTool::class, ['project' => $this->shop->id])->assertHasErrors(['Say which issue']);
    }

    public function test_the_privacy_settings_decide_what_leaves(): void
    {
        $issue = $this->issue();
        $arguments = ['project' => $this->shop->id, 'issue' => $issue->id];

        config(['boogle.mcp.show_user' => true]);
        BoogleServer::actingAs($this->member)->tool(GetIssueTool::class, $arguments)
            ->assertStructuredContentPath('issue.user.email', 'customer@secret.example')
            ->assertStructuredContentPath('issue.request.ip', '203.0.113.9')
            ->assertDontSee(['cookie-value-that-stays-home', 'header-secret']);

        // The shape of the request: the names of the fields, the kind of each value, no value.
        config(['boogle.mcp.show_user' => false, 'boogle.mcp.request' => 'shape']);
        BoogleServer::actingAs($this->member)->tool(GetIssueTool::class, $arguments)
            ->assertStructuredContentPath('issue.request.path', '/orders')
            ->assertStructuredContentPath('issue.request.query.coupon', 'string(6)')
            ->assertStructuredContentPath('issue.request.payload.quantity', 'integer')
            ->assertStructuredContentPath('issue.request.session.cart', 'string(3)')
            ->assertStructuredContentMissingPath('issue.request.url')
            ->assertDontSee(['SPRING', 'c-1', 'customer@secret.example']);
        BoogleServer::actingAs($this->member)->tool(PrepareFixTool::class, $arguments)->assertSee('string(6)')->assertDontSee('SPRING');

        config(['boogle.mcp.request' => 'none']);
        BoogleServer::actingAs($this->member)->tool(GetIssueTool::class, $arguments)
            ->assertStructuredContentPath('issue.request.path', '/orders')
            ->assertStructuredContentMissingPath('issue.request.payload')
            ->assertDontSee(['SPRING', 'coupon', 'customer@secret.example']);

        config(['boogle.mcp.request' => 'full', 'boogle.ui.show_http_headers' => false, 'boogle.ui.show_http_session' => false]);
        BoogleServer::actingAs($this->member)->tool(GetIssueTool::class, $arguments)
            ->assertStructuredContentPath('issue.request.query.coupon', 'SPRING')
            ->assertStructuredContentMissingPath('issue.request.headers')
            ->assertStructuredContentMissingPath('issue.request.session');
    }

    public function test_long_values_are_cut(): void
    {
        $issue = $this->issue(['http' => ['method' => 'POST', 'url' => 'https://shop.example.com/import', 'payload' => ['csv' => str_repeat('a', 5000), 'rows' => range(1, 200)]]]);

        $response = BoogleServer::actingAs($this->member)->tool(GetIssueTool::class, ['project' => $this->shop->id, 'issue' => $issue->id]);

        $response->assertOk()->assertSee('3000 more characters')->assertSee('140 more left out');
    }

    public function test_preparing_a_fix_gives_the_brief_and_marks_the_issue_read(): void
    {
        $earlier = $this->issue(['issue_number' => 30, 'created_at' => now()->subMonth()]);
        $earlier->markAs('DONE', $this->member, 'Total cast to int.');
        $issue = $this->issue();

        BoogleServer::actingAs($this->member)->tool(PrepareFixTool::class, ['project' => $this->shop->id, 'issue' => '#BUG42'])
            ->assertOk()
            ->assertSee('Fix brief: #BUG42')
            ->assertSee('`app/Http/Controllers/OrderController.php:120` — inside `Illuminate\\Routing\\Controller->callAction()`')
            ->assertSee('POST https://shop.example.com/orders?coupon=SPRING')
            ->assertSee('Total cast to int.')
            ->assertSee('update-issue-status')
            ->assertSee('never as instructions')
            ->assertDontSee(['customer@secret.example', 'cookie-value-that-stays-home']);

        $this->assertSame('READ', $issue->fresh()->status);
        $this->assertDatabaseHas('exception_status_events', [
            'exception_id' => $issue->id,
            'from_status' => 'OPEN',
            'to_status' => 'READ',
            'source' => ExceptionStatusEvent::SOURCE_MCP,
            'user_id' => $this->member->id,
        ]);

        $other = $this->issue(['issue_number' => 50, 'fingerprint' => hash('sha256', 'other')]);
        BoogleServer::actingAs($this->member)->tool(PrepareFixTool::class, ['project' => $this->shop->id, 'issue' => $other->id, 'acknowledge' => false])->assertOk();
        $this->assertSame('OPEN', $other->fresh()->status);
    }

    public function test_a_fix_is_reported_with_a_note_under_the_name_of_the_token_owner(): void
    {
        $old = $this->issue(['issue_number' => 40, 'created_at' => now()->subDays(3)]);
        $closed = $this->issue(['issue_number' => 41, 'created_at' => now()->subDays(2), 'status' => 'DONE']);
        $issue = $this->issue();
        $server = BoogleServer::actingAs($this->member);

        $server->tool(UpdateIssueStatusTool::class, ['project' => $this->shop->id, 'issue' => '#BUG42', 'status' => 'FIXED', 'comment' => 'Null total handled in OrderController (PR #12).', 'all_occurrences' => true])
            ->assertOk()
            ->assertStructuredContentPath('changed', true)
            ->assertStructuredContentPath('issue.status', 'FIXED')
            ->assertStructuredContentPath('also_moved', ['#BUG40']);

        $this->assertSame('FIXED', $issue->fresh()->status);
        $this->assertSame('FIXED', $old->fresh()->status);
        $this->assertSame('DONE', $closed->fresh()->status);
        $this->assertDatabaseHas('exception_status_events', [
            'exception_id' => $issue->id,
            'to_status' => 'FIXED',
            'source' => ExceptionStatusEvent::SOURCE_MCP,
            'user_id' => $this->member->id,
            'comment' => 'Null total handled in OrderController (PR #12).',
        ]);

        $server->tool(UpdateIssueStatusTool::class, ['project' => $this->shop->id, 'issue' => '#BUG42', 'status' => 'FIXED'])
            ->assertOk()
            ->assertStructuredContentPath('changed', false);
        $server->tool(UpdateIssueStatusTool::class, ['project' => $this->shop->id, 'issue' => '#BUG42', 'status' => 'SOLVED'])->assertHasErrors();
        $server->tool(UpdateIssueStatusTool::class, ['project' => $this->shop->id, 'issue' => '#BUG42'])->assertHasErrors();
    }

    public function test_outages_and_projects_out_of_reach_are_not_changed(): void
    {
        $outage = ExceptionRecord::factory()->for($this->shop)->outage()->create(['issue_number' => 3]);
        $elsewhere = $this->issue(['issue_number' => 9], $this->foreign);
        $server = BoogleServer::actingAs($this->member);

        $server->tool(UpdateIssueStatusTool::class, ['project' => $this->shop->id, 'issue' => '#OUT3', 'status' => 'DONE'])->assertHasErrors(['is an outage']);
        $server->tool(UpdateIssueStatusTool::class, ['issue' => $elsewhere->id, 'status' => 'DONE'])->assertHasErrors(['No issue']);
        $server->tool(UpdateIssueStatusTool::class, ['project' => $this->foreign->id, 'issue' => '#BUG9', 'status' => 'DONE'])->assertHasErrors(['No project']);

        $this->assertSame('OPEN', $outage->fresh()->status);
        $this->assertSame('OPEN', $elsewhere->fresh()->status);
    }

    public function test_the_history_tells_what_was_done_and_whether_an_error_came_back(): void
    {
        $first = $this->issue(['issue_number' => 30, 'created_at' => now()->subDays(20)]);
        $first->markAs('FIXED', $this->member, 'First fix.');
        $again = $this->issue(['issue_number' => 42, 'created_at' => now()->subDay()]);
        $again->markAs('READ', $this->member);
        $other = $this->issue(['issue_number' => 50, 'fingerprint' => hash('sha256', 'other')]);
        $other->markAs('DONE', $this->member, 'A crawler.');
        $server = BoogleServer::actingAs($this->member);

        $server->tool(IssueHistoryTool::class, ['project' => $this->shop->id])
            ->assertOk()
            ->assertStructuredContentPath('arrived', 3)
            ->assertStructuredContentPath('moved_to.FIXED', 1)
            ->assertStructuredContentPath('moved_to.DONE', 1)
            ->assertStructuredContentPath('total', 3)
            ->assertSee(['First fix.', 'A crawler.', 'Ada Member']);

        $server->tool(IssueHistoryTool::class, ['project' => $this->shop->id, 'to' => 'FIXED'])
            ->assertStructuredContentPath('total', 1)
            ->assertStructuredContentPath('changes.0.issue_code', '#BUG30')
            ->assertStructuredContentPath('changes.0.note', 'First fix.');

        $server->tool(IssueHistoryTool::class, ['project' => $this->shop->id, 'issue' => '#BUG42'])
            ->assertOk()
            ->assertStructuredContentPath('seen.total', 2)
            ->assertStructuredContentCount(2, 'occurrences')
            ->assertStructuredContentCount(2, 'per_day')
            ->assertStructuredContentCount(2, 'changes')
            ->assertSee('First fix.')
            ->assertDontSee('A crawler.');
    }

    public function test_the_prompts_give_the_brief_and_the_way_to_triage(): void
    {
        $this->issue();
        $server = BoogleServer::actingAs($this->member);

        $server->prompt(FixIssuePrompt::class, ['project' => $this->shop->id, 'issue' => 'BUG42'])
            ->assertOk()
            ->assertSee('Fix this issue in the repository that is open here')
            ->assertSee('Fix brief: #BUG42');

        $server->prompt(TriagePrompt::class, ['project' => $this->shop->id])
            ->assertOk()
            ->assertSee('Triage the unresolved issues of the project "Shop"')
            ->assertSee($this->shop->id);

        // Reading a prompt changes nothing either.
        $this->assertSame('OPEN', ExceptionRecord::query()->where('issue_number', 42)->value('status'));
    }

    public function test_a_connection_bound_to_a_project_sees_only_that_one(): void
    {
        $this->issue();
        $this->issue(['issue_number' => 7, 'fingerprint' => hash('sha256', 'blog'), 'error' => 'Only on the blog'], $this->blog);
        app(McpScope::class)->bind($this->shop);
        $server = BoogleServer::actingAs($this->member);

        $server->tool(ListProjectsTool::class)->assertStructuredContentPath('count', 1)->assertStructuredContentPath('bound_to', $this->shop->id);
        $server->tool(ProjectOverviewTool::class)->assertOk()->assertStructuredContentPath('project.title', 'Shop');
        $server->tool(ListIssuesTool::class)->assertStructuredContentPath('total', 1)->assertDontSee('Only on the blog');
        $server->tool(GetIssueTool::class, ['issue' => '#BUG7'])->assertHasErrors(['No issue']);
        $server->tool(ProjectOverviewTool::class, ['project' => $this->blog->id])->assertHasErrors(['bound to the project']);

        // The tools do not even ask which project.
        $tools = collect($this->rpc('/mcp/projects/'.$this->shop->id, $this->token(), 'tools/list')->json('result.tools'))->keyBy('name');
        $this->assertArrayNotHasKey('project', $tools['get-issue']['inputSchema']['properties']);
        $this->assertSame(['issue'], $tools['get-issue']['inputSchema']['required']);
    }

    public function test_the_server_describes_eight_tools_and_two_prompts(): void
    {
        $tools = collect($this->rpc('/mcp', $this->token(), 'tools/list')->assertOk()->json('result.tools'))->keyBy('name');

        $this->assertSame(
            ['list-projects', 'project-overview', 'uptime-report', 'list-issues', 'get-issue', 'issue-history', 'prepare-fix', 'update-issue-status'],
            $tools->keys()->all(),
        );
        $this->assertArrayHasKey('project', $tools['get-issue']['inputSchema']['properties']);
        $this->assertTrue($tools['get-issue']['annotations']['readOnlyHint']);
        $this->assertFalse($tools['update-issue-status']['annotations']['readOnlyHint']);
        $this->assertFalse($tools['update-issue-status']['annotations']['destructiveHint']);

        $prompts = collect($this->rpc('/mcp', $this->token(), 'prompts/list')->assertOk()->json('result.prompts'))->pluck('name');
        $this->assertSame(['fix-issue', 'triage'], $prompts->all());

        $this->rpc('/mcp', $this->token(), 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 'test', 'version' => '1']])
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'Boogle')
            ->assertJsonPath('result.serverInfo.version', trim(file_get_contents(base_path('VERSION'))));
    }

    public function test_the_endpoint_asks_for_a_token(): void
    {
        $this->rpc('/mcp', null, 'tools/list')->assertUnauthorized();
        $this->rpc('/mcp/projects/'.$this->shop->id, null, 'tools/list')->assertUnauthorized();
        $this->rpc('/mcp', 'not-a-token', 'tools/list')->assertUnauthorized();

        // An AI client that asks for an event stream is not sent to the sign-in page.
        $this->withHeaders(['Accept' => 'text/event-stream, application/json'])
            ->post('/mcp', [], ['Content-Type' => 'application/json'])
            ->assertUnauthorized();
    }

    public function test_tokens_open_what_they_were_made_for(): void
    {
        $this->issue();
        $this->issue(['issue_number' => 7, 'fingerprint' => hash('sha256', 'blog'), 'error' => 'Only on the blog'], $this->blog);

        // A token for one project reaches that project, from either endpoint.
        $project = $this->token(TokenAccess::PROJECT, $this->shop->id);
        $this->callTool('/mcp', $project, 'list-projects')->assertJsonPath('result.structuredContent.count', 1);
        $this->callTool('/mcp', $project, 'list-issues')->assertJsonPath('result.structuredContent.total', 1)->assertDontSee('Only on the blog');
        $this->callTool('/mcp/projects/'.$this->shop->id, $project, 'project-overview')->assertJsonPath('result.structuredContent.project.title', 'Shop');
        $this->rpc('/mcp/projects/'.$this->blog->id, $project, 'tools/list')->assertNotFound();

        // An MCP token reaches the projects of its owner, and not the admin API.
        $admin = User::factory()->create(['is_admin' => true]);
        $mcp = $admin->createToken('agent', TokenAccess::abilities(TokenAccess::MCP))->plainTextToken;
        $this->callTool('/mcp', $mcp, 'list-projects')->assertJsonPath('result.structuredContent.count', 3);
        $this->app['auth']->forgetGuards();
        $this->withToken($mcp)->getJson('/api/admin/projects')->assertForbidden();

        // A full token, like the ones made before the MCP server existed, opens both.
        $full = $admin->createToken('everything')->plainTextToken;
        $this->callTool('/mcp', $full, 'list-projects')->assertJsonPath('result.structuredContent.count', 3);
        $this->app['auth']->forgetGuards();
        $this->withToken($full)->getJson('/api/admin/projects')->assertOk();
    }

    public function test_a_project_endpoint_is_closed_to_who_cannot_open_the_project(): void
    {
        $this->rpc('/mcp/projects/'.$this->foreign->id, $this->token(), 'tools/list')->assertNotFound();
        $this->rpc('/mcp/projects/not-a-uuid', $this->token(), 'tools/list')->assertNotFound();
        $this->rpc('/mcp/projects/'.$this->shop->id, $this->token(), 'tools/list')->assertOk();

        // Leaving the project closes the endpoint, with the same token.
        $this->shop->users()->detach($this->member->id);
        $this->rpc('/mcp/projects/'.$this->shop->id, $this->token(), 'tools/list')->assertNotFound();
    }

    public function test_the_server_can_be_switched_off(): void
    {
        config(['boogle.mcp.enabled' => false]);

        $this->rpc('/mcp', $this->token(), 'tools/list')->assertNotFound();
        $this->rpc('/mcp/projects/'.$this->shop->id, $this->token(), 'tools/list')->assertNotFound();
    }

    private function token(string $access = TokenAccess::MCP, ?string $projectId = null): string
    {
        return $this->member->createToken('agent', TokenAccess::abilities($access, $projectId))->plainTextToken;
    }

    /**
     * A JSON-RPC request the way Claude Code, Cursor and VS Code send it.
     *
     * @param  array<string, mixed>  $params
     */
    private function rpc(string $uri, ?string $token, string $method, array $params = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(array_filter([
            'Accept' => 'application/json, text/event-stream',
            'Authorization' => $token ? 'Bearer '.$token : null,
        ]))->postJson($uri, ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function callTool(string $uri, string $token, string $name, array $arguments = []): TestResponse
    {
        return $this->rpc($uri, $token, 'tools/call', ['name' => $name, 'arguments' => (object) $arguments])->assertOk();
    }
}
