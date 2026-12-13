<?php

namespace App\Http\Controllers\Panel;

use App\Audit\Audit;
use App\Auth\EmailCodes;
use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use App\Models\SsoIdentity;
use App\Models\SsoProvider;
use App\Models\User;
use App\Support\TokenAccess;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passkeys\Passkey;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $pending = $request->session()->get('auth.2fa.pending_secret');

        return Inertia::render('profile', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'is_admin' => $user->isAdmin(),
            ],
            'notifications' => $user->notificationSettings(),
            'twoFactor' => [
                'enabled' => $user->hasTwoFactorEnabled(),
                'enabled_at' => $user->google2fa_enabled_at?->toIso8601String(),
                'recovery_codes_left' => $user->recoveryCodesLeft(),
                'pending' => $pending ? [
                    'secret' => $pending,
                    'qr' => $this->qrCode(app('pragmarx.google2fa')->getQRCodeUrl(config('app.name'), $user->email, $pending)),
                ] : null,
            ],
            'emailCodes' => [
                'enabled' => $user->usesEmailCodes(),
                'pending' => app(EmailCodes::class)->isPending($request->session(), 'setup'),
                'email' => $user->email,
            ],
            'passkeys' => $user->passkeys()->latest()->get()->map(fn (Passkey $passkey): array => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'last_used_at' => $passkey->last_used_at?->toIso8601String(),
                'created_at' => $passkey->created_at?->toIso8601String(),
            ])->all(),
            'identities' => $this->identities($user),
            // Adding or removing a passkey asks "is it you?" again after a while (`password.confirm`).
            'confirmed' => time() - (int) $request->session()->get('auth.password_confirmed_at', 0) < (int) config('auth.password_timeout', 10800),
            'tokens' => self::tokens($user),
            // What a token can be limited to: the MCP server, or the MCP server of one project.
            'projects' => $user->accessibleProjectsQuery()->orderBy('title')->orderBy('id')->get(['id', 'title'])
                ->map(fn ($project): array => ['id' => $project->id, 'title' => $project->title])->all(),
            'mcp' => ['enabled' => (bool) config('boogle.mcp.enabled', true), 'endpoint' => route('mcp')],
            // Shown once, right after they are made.
            'plainToken' => $request->session()->get('plain_token'),
            'recoveryCodes' => $request->session()->get('recovery_codes'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$request->user()->id],
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Profile saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update(['password' => $request->password]);
        Audit::access('auth.password-changed', $request->user());

        return back()->with('success', 'Password updated.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $settings = $request->validate([
            'mail' => ['required', 'boolean'],
            'snooze_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        $user = $request->user();
        $user->update([
            'settings' => array_merge($user->settings ?? [], [
                'notifications' => [
                    'mail' => (bool) $settings['mail'],
                    'snooze_minutes' => (int) $settings['snooze_minutes'],
                ],
            ]),
        ]);

        return back()->with('success', 'Notification preferences saved.');
    }

    public function enableTwoFactor(Request $request): RedirectResponse
    {
        if ($request->user()->hasTwoFactorEnabled()) {
            return back()->with('error', 'Two-factor authentication is already on.');
        }

        $request->session()->put('auth.2fa.pending_secret', app('pragmarx.google2fa')->generateSecretKey());

        return back();
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:12'],
        ]);

        $secret = $request->session()->get('auth.2fa.pending_secret');

        if (! $secret) {
            return back()->with('error', 'The setup expired. Start it again.');
        }

        if (! app('pragmarx.google2fa')->verifyKey($secret, preg_replace('/\s+/', '', $data['code']))) {
            throw ValidationException::withMessages(['code' => 'Invalid authentication code.']);
        }

        $user = $request->user();
        $user->update([
            'google2fa_secret' => encrypt($secret),
            'google2fa_enabled_at' => now(),
        ]);
        $codes = $user->regenerateRecoveryCodes();

        $request->session()->forget('auth.2fa.pending_secret');
        $request->session()->put('auth.2fa.passed', true);
        Audit::access('auth.two-factor-enabled', $user, ['method' => 'app']);

        return back()
            ->with('success', 'Two-factor authentication is on. Keep the recovery codes somewhere safe.')
            ->with('recovery_codes', $codes);
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        abort_unless($request->user()->hasTwoFactorEnabled(), 404);
        Audit::access('auth.recovery-codes-generated', $request->user());

        return back()
            ->with('success', 'New recovery codes: the old ones no longer work.')
            ->with('recovery_codes', $request->user()->regenerateRecoveryCodes());
    }

    public function cancelTwoFactorSetup(Request $request): RedirectResponse
    {
        $request->session()->forget('auth.2fa.pending_secret');

        return back();
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $request->user()->update([
            'google2fa_secret' => null,
            'google2fa_enabled_at' => null,
            'google2fa_recovery_codes' => null,
        ]);

        $request->session()->forget('auth.2fa.pending_secret');
        $request->session()->put('auth.2fa.passed', true);
        Audit::access('auth.two-factor-disabled', $request->user(), ['method' => 'app']);

        return back()->with('success', 'Two-factor authentication is off.');
    }

    /**
     * Sends the code that proves the mailbox before codes by email are switched on.
     */
    public function sendEmailCode(Request $request, EmailCodes $codes): RedirectResponse
    {
        if (($problem = $codes->send($request->user(), $request->session(), 'setup')) !== null) {
            return back()->with('error', $problem);
        }

        return back()->with('success', "We sent a code to {$request->user()->email}.");
    }

    public function enableEmailCodes(Request $request, EmailCodes $codes): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:12']]);
        $user = $request->user();

        if (! $codes->check($user, $request->session(), 'setup', $data['code'])) {
            throw ValidationException::withMessages(['code' => 'The code is not right.']);
        }

        $user->forceFill(['email_two_factor_at' => now()])->save();
        $request->session()->put(SecondFactor::PASSED, true);
        Audit::access('auth.two-factor-enabled', $user, ['method' => 'email']);

        return back()->with('success', 'Codes by email are on: you will be asked for one after your password.');
    }

    public function disableEmailCodes(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $request->user()->forceFill(['email_two_factor_at' => null])->save();
        Audit::access('auth.two-factor-disabled', $request->user(), ['method' => 'email']);

        return back()->with('success', 'Codes by email are off.');
    }

    /**
     * Forgets a provider of single sign-on for this account: signing in with it links the account again.
     */
    public function destroyIdentity(Request $request, SsoIdentity $identity): RedirectResponse
    {
        abort_unless((string) $identity->user_id === (string) $request->user()->getKey(), 404);

        $identity->delete();
        Audit::access('auth.sso-unlinked', $request->user(), ['provider' => $identity->provider]);

        return back()->with('success', 'Sign-in removed.');
    }

    public function createApiToken(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'token_name' => ['required', 'string', 'max:255'],
            'access' => ['nullable', Rule::in([TokenAccess::FULL, TokenAccess::MCP, TokenAccess::PROJECT])],
            // Only a project its owner can open: a token never reaches further than the person.
            'project_id' => ['nullable', 'required_if:access,'.TokenAccess::PROJECT, 'uuid', Rule::exists('projects', 'id')->where(
                fn ($query) => $query->whereIn('id', $user->accessibleProjectsQuery()->select('projects.id'))
            )],
        ], [], ['project_id' => 'project']);

        $access = $data['access'] ?? TokenAccess::FULL;
        $projectId = $access === TokenAccess::PROJECT ? $data['project_id'] : null;

        $token = $user->createToken($data['token_name'], TokenAccess::abilities($access, $projectId));
        Audit::action('api-tokens.created', $user, array_filter(['token' => $data['token_name'], 'access' => $access, 'project_id' => $projectId]));

        return back()
            ->with('success', 'API token created: copy it now, it is shown only once.')
            ->with('plain_token', $token->plainTextToken);
    }

    /**
     * The tokens of a person, each with what it opens.
     *
     * @return list<array<string, mixed>>
     */
    public static function tokens(User $user, ?string $projectId = null): array
    {
        $tokens = $user->tokens()->latest()->get();
        $described = $tokens->mapWithKeys(fn ($token): array => [$token->id => TokenAccess::describe($token->abilities)]);
        $titles = $user->accessibleProjectsQuery()
            ->whereIn('projects.id', $described->pluck('project_id')->filter()->unique())
            ->pluck('title', 'id');

        return $tokens
            ->filter(fn ($token): bool => $projectId === null || $described[$token->id]['project_id'] === $projectId)
            ->map(fn ($token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'access' => $described[$token->id]['access'],
                'project' => $described[$token->id]['project_id'] ? ($titles[$described[$token->id]['project_id']] ?? null) : null,
                'created_at' => $token->created_at?->toIso8601String(),
                'last_used_at' => $token->last_used_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    public function revokeApiToken(Request $request, int $tokenId): RedirectResponse
    {
        $request->user()->tokens()->where('id', $tokenId)->delete();
        Audit::action('api-tokens.revoked', $request->user(), ['token_id' => $tokenId]);

        return back()->with('success', 'API token revoked.');
    }

    /**
     * @return list<array{id: int, provider: string, email: ?string, last_login_at: ?string}>
     */
    private function identities(User $user): array
    {
        $names = SsoProvider::query()->pluck('name', 'slug');
        $environment = SsoProvider::fromEnvironment();

        return $user->ssoIdentities()->orderBy('provider')->get()
            ->map(fn (SsoIdentity $identity): array => [
                'id' => $identity->id,
                'provider' => $environment?->slug === $identity->provider ? $environment->name : ($names[$identity->provider] ?? $identity->provider),
                'email' => $identity->email,
                'last_login_at' => $identity->last_login_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    private function qrCode(string $url): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd)))->writeString($url);

        // Without the XML prolog, so it can be inlined.
        return trim(substr($svg, strpos($svg, '<svg')));
    }
}
