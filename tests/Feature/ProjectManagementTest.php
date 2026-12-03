<?php

namespace Tests\Feature;

use App\Models\ExceptionRecord;
use App\Models\Project;
use App\Models\ProjectGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_who_creates_a_project_owns_and_manages_it(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('panel.projects.store'), [
            'title' => 'Storefront',
            'url' => 'https://shop.example.com',
            'uptime_enabled' => true,
        ])->assertRedirect();

        $project = Project::firstOrFail();
        $this->assertTrue($user->ownsProject($project));
        $this->assertNull($project->group_id);

        $this->get(route('panel.projects.installation', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/installation')
                ->where('credentials.token', $project->api_token)
                ->where('received', false));

        $this->get(route('panel.projects.edit', $project))->assertOk();
        $this->patch(route('panel.projects.update', $project), ['title' => 'Shop', 'uptime_enabled' => false])->assertSessionHas('success');
        $this->assertSame('Shop', $project->fresh()->title);

        $token = $project->api_token;
        $this->post(route('panel.projects.token', $project))->assertSessionHas('success');
        $this->assertNotSame($token, $project->fresh()->api_token);
    }

    public function test_members_who_do_not_own_a_project_cannot_manage_it(): void
    {
        $member = User::factory()->create();
        $project = Project::factory()->create();
        $project->users()->attach($member->id, ['is_owner' => false]);

        $this->actingAs($member);
        $this->get(route('panel.projects.show', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('project.can_manage', false));
        $this->get(route('panel.projects.edit', $project))->assertForbidden();
        $this->get(route('panel.projects.installation', $project))->assertForbidden();
        $this->post(route('panel.projects.token', $project))->assertForbidden();
        $this->delete(route('panel.projects.destroy', $project))->assertForbidden();
    }

    public function test_members_cannot_file_a_project_in_a_group(): void
    {
        $member = User::factory()->create();
        $group = ProjectGroup::factory()->create();

        $this->actingAs($member)->post(route('panel.projects.store'), [
            'title' => 'Storefront',
            'uptime_enabled' => false,
            'group_id' => $group->id,
        ]);

        $this->assertNull(Project::firstOrFail()->group_id);
    }

    public function test_project_pages_never_send_the_token_to_people_who_cannot_manage_the_project(): void
    {
        $member = User::factory()->create();
        $project = Project::factory()->create();
        $project->users()->attach($member->id);
        ExceptionRecord::factory()->for($project)->create();

        $this->actingAs($member);

        foreach ([route('panel.projects.show', $project), route('panel.projects.exceptions.index', $project), route('panel.dashboard'), route('panel.projects.index')] as $url) {
            $this->get($url)->assertOk()->assertDontSee($project->api_token);
        }
    }

    public function test_the_project_list_shows_activity_and_health(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $project = Project::factory()->create(['title' => 'Storefront']);
        ExceptionRecord::factory()->for($project)->count(3)->create(['created_at' => now()]);

        $this->actingAs($admin)->get(route('panel.projects.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->where('projects.0.title', 'Storefront')
                ->where('projects.0.open_count', 3)
                ->where('projects.0.activity.13', 3)
                ->where('projects.0.can_manage', true));
    }

    public function test_errors_are_pages_of_the_panel(): void
    {
        config(['app.debug' => false]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/projects/'.fake()->uuid())
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 404));
    }

    public function test_panel_responses_carry_security_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
