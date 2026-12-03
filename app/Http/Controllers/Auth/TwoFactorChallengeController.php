<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorChallengeController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function create(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has('auth.2fa.user_id')) {
            return redirect()->route('login');
        }

        return Inertia::render('auth/two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:12', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:32', 'required_without:code'],
        ]);

        $userId = $request->session()->get('auth.2fa.user_id');
        $remember = (bool) $request->session()->get('auth.2fa.remember', false);

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::find($userId);

        if (! $user || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['auth.2fa.user_id', 'auth.2fa.remember']);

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

            throw ValidationException::withMessages([
                $field => $field === 'recovery_code' ? __('Invalid recovery code.') : __('Invalid authentication code.'),
            ]);
        }

        RateLimiter::clear($key);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget(['auth.2fa.user_id', 'auth.2fa.remember']);
        $request->session()->put('auth.2fa.passed', true);

        $redirect = redirect()->intended(route('panel.dashboard'));

        if ($field === 'recovery_code') {
            $left = $user->recoveryCodesLeft();
            $redirect->with('success', $left > 0
                ? trans_choice('{1} Signed in with a recovery code. :count code left.|[2,*] Signed in with a recovery code. :count codes left.', $left)
                : __('Signed in with your last recovery code: create new ones from your profile.'));
        }

        return $redirect;
    }
}
