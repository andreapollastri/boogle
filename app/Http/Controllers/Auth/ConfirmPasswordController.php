<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Sso\SsoSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Confirm it is you" before a sensitive change (adding or removing a passkey, managing single
 * sign-on): the password, a passkey, or a round trip through the provider the person came from.
 */
class ConfirmPasswordController extends Controller
{
    public function show(Request $request): Response
    {
        $session = SsoSession::of($request, $request->user());

        return Inertia::render('auth/confirm-password', [
            'provider' => $session === null ? null : ['slug' => $session['provider'], 'name' => $session['name']],
            'passkeys' => $request->user()->passkeys()->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $request->session()->passwordConfirmed();

        return redirect()->intended(route('panel.profile').'#security');
    }
}
