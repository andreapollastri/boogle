<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login|jane@example.org|127.0.0.1');
    }

    public function test_the_login_page_is_an_inertia_page(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('auth/login'));
    }

    public function test_a_user_signs_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.org']);

        $this->post('/login', ['email' => 'jane@example.org', 'password' => 'password'])
            ->assertRedirect(route('panel.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sign_in_attempts_are_throttled(): void
    {
        User::factory()->create(['email' => 'jane@example.org']);

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'jane@example.org', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        // Even the right password waits once the limit is reached.
        $this->post('/login', ['email' => 'jane@example.org', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('Too many sign-in attempts. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn('login|jane@example.org|127.0.0.1')])]);
        $this->assertGuest();
    }

    public function test_two_factor_sign_in_accepts_a_recovery_code_once(): void
    {
        $google2fa = new Google2FA;
        $user = User::factory()->create(['email' => 'jane@example.org']);
        $user->update(['google2fa_secret' => encrypt($google2fa->generateSecretKey()), 'google2fa_enabled_at' => now()]);
        [$code] = $user->regenerateRecoveryCodes();

        $this->post('/login', ['email' => 'jane@example.org', 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $this->post(route('two-factor.store'), ['recovery_code' => $code])->assertRedirect(route('panel.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(7, $user->fresh()->recoveryCodesLeft());

        // The same code does not work twice.
        $this->post('/logout');
        $this->post('/login', ['email' => 'jane@example.org', 'password' => 'password']);
        $this->post(route('two-factor.store'), ['recovery_code' => $code])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_turning_two_factor_on_returns_recovery_codes_and_off_needs_the_password(): void
    {
        $google2fa = new Google2FA;
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.2fa.passed' => true]);

        $this->post(route('panel.profile.two-factor.enable'))->assertRedirect();
        $secret = session('auth.2fa.pending_secret');
        $this->assertNotNull($secret);

        $this->post(route('panel.profile.two-factor.confirm'), ['code' => $google2fa->getCurrentOtp($secret)])
            ->assertSessionHas('recovery_codes', fn (array $codes) => count($codes) === 8);
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $this->delete(route('panel.profile.two-factor.disable'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $this->delete(route('panel.profile.two-factor.disable'), ['password' => 'password'])->assertSessionHas('success');
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_an_administrator_turns_off_two_factor_for_someone_who_lost_their_phone(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $user->update(['google2fa_secret' => encrypt('SECRET'), 'google2fa_enabled_at' => now()]);

        $this->actingAs($admin)->delete(route('panel.users.two-factor.reset', $user))->assertSessionHas('success');

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_the_forgot_password_form_does_not_tell_who_has_an_account(): void
    {
        $this->post(route('password.email'), ['email' => 'nobody@example.org'])
            ->assertSessionHas('status', 'If the address has an account, a reset link is on its way.')
            ->assertSessionHasNoErrors();
    }
}
