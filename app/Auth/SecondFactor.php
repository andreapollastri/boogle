<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The second step of a sign-in, the same after a password and after a provider that leaves it to
 * Boogle: an authenticator app, a passkey or security key, or a code by email — whichever the
 * account has set up. A passkey used to sign in without a password is already two factors.
 */
final class SecondFactor
{
    public const string APP = 'app';

    public const string PASSKEY = 'passkey';

    public const string EMAIL = 'email';

    /** Where the person who passed the first step waits in the session. */
    public const string USER = 'auth.2fa.user_id';

    public const string REMEMBER = 'auth.2fa.remember';

    /** Set once both steps are done: `EnsureTwoFactorChallengePassed` reads it. */
    public const string PASSED = 'auth.2fa.passed';

    /**
     * The ways this account can prove itself after the password, strongest first.
     *
     * @return list<string>
     */
    public static function methods(User $user): array
    {
        return array_values(array_filter([
            $user->hasTwoFactorEnabled() ? self::APP : null,
            $user->passkeys()->exists() ? self::PASSKEY : null,
            $user->usesEmailCodes() ? self::EMAIL : null,
        ]));
    }

    /**
     * Puts the person on the second step, or returns null when the account has no second factor.
     */
    public static function handOver(Request $request, User $user, bool $remember): ?Response
    {
        $methods = self::methods($user);

        if ($methods === []) {
            return null;
        }

        $request->session()->put([self::USER => $user->getKey(), self::REMEMBER => $remember]);

        if (in_array(self::APP, $methods, true) || in_array(self::PASSKEY, $methods, true)) {
            return redirect()->route('two-factor.challenge');
        }

        // Codes by email only: one is sent at once, as the person expects it.
        if (($problem = app(EmailCodes::class)->send($user, $request->session(), 'login')) !== null) {
            $request->session()->forget([self::USER, self::REMEMBER]);

            throw ValidationException::withMessages(['email' => $problem]);
        }

        return redirect()->route('email-code.show');
    }

    /**
     * Who passed the first step in this session and still owes the second.
     */
    public static function challenged(Request $request): ?User
    {
        $id = $request->session()->get(self::USER);

        return $id === null ? null : User::query()->find($id);
    }

    /**
     * Both steps are done: the person is signed in.
     */
    public static function complete(Request $request, User $user): void
    {
        $remember = (bool) $request->session()->pull(self::REMEMBER, false);
        $request->session()->forget(self::USER);

        auth()->guard('web')->login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put(self::PASSED, true);
    }
}
