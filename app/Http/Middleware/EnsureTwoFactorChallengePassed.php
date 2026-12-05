<?php

namespace App\Http\Middleware;

use App\Auth\SecondFactor;
use App\Models\SsoProvider;
use App\Sso\SsoSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A session that skipped the second step (opened before it was set up elsewhere, for example) goes
 * back to it: an authenticator app, a passkey or a code by email, whichever the account has.
 */
class EnsureTwoFactorChallengePassed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // "Single sign-on only": a session opened otherwise ends here, except for administrators.
        if (SsoProvider::isTheOnlyWayIn() && ! $user->isAdmin() && SsoSession::of($request, $user) === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['sso' => __('Sign in with the account of your organisation.')]);
        }

        if ($request->session()->get(SecondFactor::PASSED, false) === true || ! $user->hasSecondFactor()) {
            return $next($request);
        }

        Auth::logout();

        return SecondFactor::handOver($request, $user, remember: false) ?? redirect()->route('login');
    }
}
