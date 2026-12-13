<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Support\TokenAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class McpPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = User::factory()->create();
        $this->project = Project::factory()->create(['title' => 'Shop']);
        $this->project->users()->attach($this->member->id, ['is_owner' => false]);
        $this->actingAs($this->member);
    }

    public function test_everyone_who_opens_a_project_sees_its_mcp_page(): void
    {
        $this->get(route('panel.projects.mcp', $this->project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/mcp')
                ->where('project.mcp', true)
                ->where('endpoint', url('/mcp/projects/'.$this->project->id))
                ->where('accountEndpoint', url('/mcp'))
                ->where('tokens', [])
                ->where('plainToken', null)
                ->where('example', '#BUG42')
                ->where('privacy.request', 'full')
                ->where('privacy.user', false));

        $this->get(route('panel.projects.mcp', Project::factory()->create()))->assertForbidden();
    }

    public function test_a_token_for_one_project_is_made_from_its_page_and_shown_once(): void
    {
        $this->from(route('panel.projects.mcp', $this->project))
            ->post(route('panel.profile.api-tokens.store'), ['token_name' => 'MCP · Shop', 'access' => 'project', 'project_id' => $this->project->id])
            ->assertRedirect(route('panel.projects.mcp', $this->project))
            ->assertSessionHas('plain_token');

        $token = $this->member->tokens()->sole();
        $this->assertSame(['mcp', 'project:'.$this->project->id], $token->abilities);
        $this->assertSame([$this->project->id], TokenAccess::projectIds($token));

        $this->get(route('panel.projects.mcp', $this->project))
            ->assertInertia(fn (Assert $page) => $page
                ->where('plainToken', fn ($plain) => is_string($plain) && str_contains($plain, '|'))
                ->where('tokens.0.name', 'MCP · Shop')
                ->where('tokens.0.access', 'project'));

        // Shown once.
        $this->get(route('panel.projects.mcp', $this->project))->assertInertia(fn (Assert $page) => $page->where('plainToken', null));
    }

    public function test_a_token_is_not_limited_to_a_project_out_of_reach(): void
    {
        $this->post(route('panel.profile.api-tokens.store'), ['token_name' => 'x', 'access' => 'project', 'project_id' => Project::factory()->create()->id])
            ->assertSessionHasErrors('project_id');
        $this->post(route('panel.profile.api-tokens.store'), ['token_name' => 'x', 'access' => 'project'])->assertSessionHasErrors('project_id');
        $this->post(route('panel.profile.api-tokens.store'), ['token_name' => 'x', 'access' => 'root'])->assertSessionHasErrors('access');

        $this->assertSame(0, $this->member->tokens()->count());
    }

    public function test_the_profile_lists_what_each_token_opens(): void
    {
        $this->post(route('panel.profile.api-tokens.store'), ['token_name' => 'Everything']);
        $this->post(route('panel.profile.api-tokens.store'), ['token_name' => 'Agent', 'access' => 'mcp']);
        $this->post(route('panel.profile.api-tokens.store'), ['token_name' => 'Shop only', 'access' => 'project', 'project_id' => $this->project->id]);

        $this->assertSame(['*'], $this->member->tokens()->where('name', 'Everything')->sole()->abilities);
        $this->assertSame(['mcp'], $this->member->tokens()->where('name', 'Agent')->sole()->abilities);

        $this->get(route('panel.profile'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('mcp.enabled', true)
                ->where('mcp.endpoint', url('/mcp'))
                ->where('projects.0.title', 'Shop')
                ->has('tokens', 3)
                ->where('tokens', fn ($tokens) => collect($tokens)->pluck('access', 'name')->sortKeys()->all() === ['Agent' => 'mcp', 'Everything' => 'full', 'Shop only' => 'project']
                    && collect($tokens)->firstWhere('name', 'Shop only')['project'] === 'Shop'));
    }

    public function test_switched_off_the_page_is_gone_and_the_tab_with_it(): void
    {
        config(['boogle.mcp.enabled' => false]);

        $this->get(route('panel.projects.mcp', $this->project))->assertNotFound();
        $this->get(route('panel.projects.show', $this->project))->assertInertia(fn (Assert $page) => $page->where('project.mcp', false));
    }
}
