<?php

namespace Tests\Feature;

use App\Audit\Audit;
use App\Mail\SignInCode;
use App\Models\AuditLog;
use App\Models\SsoProvider;
use App\Models\User;
use App\Sso\SsoSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passkeys\Passkeys;
use Tests\TestCase;

/**
 * The second factors besides the authenticator app (passkeys and security keys, codes by email),
 * passwordless passkeys, and the audit log that records all of it.
 */
class SignInSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function withPasskey(User $user, string $credentialId = 'Y3JlZGVudGlhbC1qYW5l'): User
    {
        $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => $credentialId, 'credential' => ['publicKey' => 'x']]);

        return $user;
    }

    public function test_a_password_is_followed_by_a_passkey_of_the_same_account(): void
    {
        $this->withPasskey(User::factory()->create(['email' => 'jane@example.org']));
        $this->withPasskey(User::factory()->create(['email' => 'john@example.org']), 'Y3JlZGVudGlhbC1qb2hu');

        $this->post('/login', ['email' => 'jane@example.org', 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $this->get(route('two-factor.challenge'))->assertInertia(fn (Assert $page) => $page
            ->component('auth/two-factor-challenge')
            ->where('authenticatorApp', false)
            ->where('passkeys', true)
            ->where('emailCodes', false));

        $options = $this->getJson(route('two-factor.passkey.options'))->assertOk()->json('options');
        $this->assertSame(['Y3JlZGVudGlhbC1qYW5l'], array_column($options['allowCredentials'], 'id'));

        $this->postJson(route('two-factor.passkey'), ['credential' => ['id' => 'bm9wZQ', 'rawId' => 'bm9wZQ', 'type' => 'public-key', 'response' => ['clientDataJSON' => 'e30', 'authenticatorData' => 'AA', 'signature' => 'AA']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('credential');
        $this->assertGuest();
    }

    public function test_without_the_first_step_there_is_no_passkey_challenge(): void
    {
        $this->getJson(route('two-factor.passkey.options'))->assertStatus(409);
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }

    public function test_codes_by_email_are_switched_on_with_a_code_and_then_asked_after_the_password(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'jane@example.org']);

        $this->actingAs($user)->withSession(['auth.2fa.passed' => true]);
        $this->post(route('panel.profile.email-codes.send'))->assertRedirect();
        $this->put(route('panel.profile.email-codes.enable'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->put(route('panel.profile.email-codes.enable'), ['code' => Mail::sent(SignInCode::class)->last()->code])->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->usesEmailCodes());
        $this->post('/logout');

        $this->post('/login', ['email' => 'jane@example.org', 'password' => 'password'])->assertRedirect(route('email-code.show'));
        $this->assertGuest();
        $this->post(route('email-code.store'), ['code' => Mail::sent(SignInCode::class)->last()->code])->assertRedirect(route('panel.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('panel.dashboard'))->assertOk();

        $this->assertSame(1, AuditLog::query()->where('event', 'auth.two-factor-enabled')->count());
    }

    public function test_an_administrator_turns_off_every_second_factor_of_someone_locked_out(): void
    {
        $admin = User::factory()->admin()->create();
        $jane = $this->withPasskey(User::factory()->create(['email_two_factor_at' => now()]));

        $this->actingAs($admin)->withSession(['auth.2fa.passed' => true])->delete(route('panel.users.two-factor.reset', $jane))->assertRedirect();

        $this->assertFalse($jane->fresh()->hasSecondFactor());
        $this->assertSame(1, AuditLog::query()->where('event', 'users.second-factor-reset')->sole()->properties['passkeys_removed']);
    }

    public function test_with_single_sign_on_only_passkeys_are_left_to_administrators_too(): void
    {
        SsoProvider::factory()->create();
        SsoSettings::setOnly(true);

        $this->assertTrue(SsoProvider::isTheOnlyWayIn());
        $this->assertFalse(Passkeys::allowsLogin(request(), $this->withPasskey(User::factory()->member()->create())->passkeys()->sole()));
        $this->assertTrue(Passkeys::allowsLogin(request(), $this->withPasskey(User::factory()->admin()->create(), 'YWRtaW4')->passkeys()->sole()));
    }

    public function test_the_audit_log_records_sign_ins_failures_and_changes_and_only_administrators_read_it(): void
    {
        User::factory()->create(['email' => 'jane@example.org']);
        $admin = User::factory()->admin()->create(['email' => 'admin@example.org']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post('/login', ['email' => 'jane@example.org', 'password' => 'wrong']);
        $this->post('/login', ['email' => 'jane@example.org', 'password' => 'password']);
        $this->post('/logout');

        $failed = AuditLog::query()->where('event', 'auth.failed')->sole();
        $this->assertSame('jane@example.org', $failed->subject_label);
        $this->assertSame('203.0.113.9', $failed->ip_address);
        $this->assertSame(1, AuditLog::query()->where('event', 'auth.login')->count());
        $this->assertSame(1, AuditLog::query()->where('event', 'auth.logout')->count());

        $this->actingAs($admin)->withSession(['auth.2fa.passed' => true])
            ->post(route('panel.projects.store'), ['title' => 'Shop', 'url' => 'https://shop.example.org', 'uptime_enabled' => false])
            ->assertSessionHasNoErrors();
        $this->assertSame('admin@example.org', AuditLog::query()->where('event', 'projects.created')->sole()->actor_label);
        $this->assertArrayNotHasKey('api_token', AuditLog::query()->where('event', 'projects.created')->sole()->properties['attributes']);

        $this->get(route('panel.audit.index', ['event' => 'auth.failed']))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('audit/index')
            ->has('entries.data', 1)
            ->where('retentionDays', 365));
        $this->assertStringContainsString('auth.failed', $this->get(route('panel.audit.export'))->assertOk()->streamedContent());

        $this->actingAs(User::factory()->member()->create())->withSession(['auth.2fa.passed' => true])->get(route('panel.audit.index'))->assertForbidden();
    }

    public function test_a_deleted_account_keeps_its_history_but_not_who_it_was(): void
    {
        $admin = User::factory()->admin()->create();
        $jane = User::factory()->create(['email' => 'jane@example.org']);
        Audit::access('auth.login', $jane);

        $this->actingAs($admin)->withSession(['auth.2fa.passed' => true])->delete(route('panel.users.destroy', $jane))->assertRedirect();

        $this->assertSame(0, AuditLog::query()->where('actor_label', 'jane@example.org')->orWhere('subject_label', 'jane@example.org')->count());
        $this->assertStringStartsWith('Deleted account #', AuditLog::query()->where('event', 'auth.login')->sole()->actor_label);
    }
}
