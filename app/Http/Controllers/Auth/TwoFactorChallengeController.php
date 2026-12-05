<?php

namespace App\Http\Controllers\Auth;

use App\Audit\Audit;
use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The second step with an authenticator app (or one of its recovery codes). The same page offers a
 * passkey or security key and a code by email, for whoever has them.
 */
class TwoFactorChallengeController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function create(Request $request): Response|RedirectResponse
    {
        if (($user = SecondFactor::challenged($request)) === null) {
            return redirect()->route('login');
        }

        $methods = SecondFactor::methods($user);

        return Inertia::render('auth/two-factor-challenge', [
            'authenticatorApp' => in_array(SecondFactor::APP, $methods, true),
            'passkeys' => in_array(SecondFactor::PASSKEY, $methods, true),
            'emailCodes' => in_array(SecondFactor::EMAIL, $methods, true),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:12', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:32', 'required_without:code'],
        ]);

        $user = SecondFactor::challenged($request);

        if (! $user || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget([SecondFactor::USER, SecondFactor::REMEMBER]);

            return redirect()->route('login')->withErrors([
                'email' => __('Two-factor session expired. Please sign in again.'),
            ]);
        }

        $key = '2fa|'.$user->id.'|'.$request->ip();
        $field = filled($data['recovery_code'] ?? null) ? 'recovery_code' : 'code';

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                $field => __('Too many attempts. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $valid = $field === 'recovery_code'
            ? $user->useRecoveryCode((string) $data['recovery_code'])
            : app('pragmarx.google2fa')->verifyKey(decrypt($user->google2fa_secret), preg_replace('/\s+/', '', (string) $data['code']));

        if (! $valid) {
            RateLimiter::hit($key, 60);
            Audit::access('auth.two-factor-failed', $user, ['method' => $field === 'recovery_code' ? 'recovery-code' : 'app']);

            throw ValidationException::withMessages([
                $field => $field === 'recovery_code' ? __('Invalid recovery code.') : __('Invalid authentication code.'),
            ]);
        }

        RateLimiter::clear($key);
        SecondFactor::complete($request, $user);

        $redirect = redirect()->intended(route('panel.dashboard'));

        if ($field === 'recovery_code') {
            Audit::access('auth.recovery-code-used', $user, ['left' => $left = $user->recoveryCodesLeft()]);

            $redirect->with('success', $left > 0
                ? trans_choice('{1} Signed in with a recovery code. :count code left.|[2,*] Signed in with a recovery code. :count codes left.', $left)
                : __('Signed in with your last recovery code: create new ones from your profile.'));
        }

        return $redirect;
    }
}
