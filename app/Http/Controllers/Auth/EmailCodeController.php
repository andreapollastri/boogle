<?php

namespace App\Http\Controllers\Auth;

use App\Audit\Audit;
use App\Auth\EmailCodes;
use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The second step for whoever uses codes by email: the first step was right, the code is asked for.
 */
class EmailCodeController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        if (($user = $this->challenged($request)) === null) {
            return redirect()->route('login');
        }

        return Inertia::render('auth/email-code', [
            'status' => $request->session()->get('status'),
            'pending' => app(EmailCodes::class)->isPending($request->session(), 'login'),
            'email' => preg_replace('/^(.).*(@.*)$/', '$1•••$2', $user->email),
            'minutes' => EmailCodes::MINUTES,
        ]);
    }

    public function store(Request $request, EmailCodes $codes): RedirectResponse
    {
        if (($user = $this->challenged($request)) === null) {
            return redirect()->route('login');
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:12']]);

        if (! $codes->check($user, $request->session(), 'login', $data['code'])) {
            Audit::access('auth.two-factor-failed', $user, ['method' => 'email']);

            // After the last attempt, or once it expired, the code is gone: back to the first step.
            if (! $codes->isPending($request->session(), 'login')) {
                $request->session()->forget([SecondFactor::USER, SecondFactor::REMEMBER]);

                return redirect()->route('login')->withErrors(['email' => __('That code no longer works. Sign in again to receive a new one.')]);
            }

            throw ValidationException::withMessages(['code' => __('The code is not right.')]);
        }

        SecondFactor::complete($request, $user);

        return redirect()->intended(route('panel.dashboard'));
    }

    /**
     * A new code; also the way in by email from the authenticator-app step, for whoever uses both.
     */
    public function resend(Request $request, EmailCodes $codes): RedirectResponse
    {
        if (($user = $this->challenged($request)) === null) {
            return redirect()->route('login');
        }

        if (($problem = $codes->send($user, $request->session(), 'login')) !== null) {
            throw ValidationException::withMessages(['code' => $problem]);
        }

        return redirect()->route('email-code.show')->with('status', __('We sent you a new code.'));
    }

    private function challenged(Request $request): ?User
    {
        $user = SecondFactor::challenged($request);

        return $user !== null && $user->usesEmailCodes() ? $user : null;
    }
}
