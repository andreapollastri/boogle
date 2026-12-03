<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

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
            'tokens' => $user->tokens()->latest()->get()->map(fn ($token) => [
                'id' => $token->id,
                'name' => $token->name,
                'created_at' => $token->created_at?->toIso8601String(),
                'last_used_at' => $token->last_used_at?->toIso8601String(),
            ])->all(),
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

        return back()
            ->with('success', 'Two-factor authentication is on. Keep the recovery codes somewhere safe.')
            ->with('recovery_codes', $codes);
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        abort_unless($request->user()->hasTwoFactorEnabled(), 404);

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

        return back()->with('success', 'Two-factor authentication is off.');
    }

    public function createApiToken(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token_name' => ['required', 'string', 'max:255'],
        ]);

        $token = $request->user()->createToken($data['token_name']);

        return back()
            ->with('success', 'API token created: copy it now, it is shown only once.')
            ->with('plain_token', $token->plainTextToken);
    }

    public function revokeApiToken(Request $request, int $tokenId): RedirectResponse
    {
        $request->user()->tokens()->where('id', $tokenId)->delete();

        return back()->with('success', 'API token revoked.');
    }

    private function qrCode(string $url): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd)))->writeString($url);

        // Without the XML prolog, so it can be inlined.
        return trim(substr($svg, strpos($svg, '<svg')));
    }
}
