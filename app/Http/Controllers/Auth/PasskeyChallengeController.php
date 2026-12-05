<?php

namespace App\Http\Controllers\Auth;

use App\Audit\Audit;
use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Http\Requests\PasskeyVerificationRequest;
use Laravel\Passkeys\Support\WebAuthn;

/**
 * A passkey or a security key as the second factor: the first step was right, and one of the
 * passkeys of that same account is asked for — only those, never somebody else's.
 */
class PasskeyChallengeController extends Controller
{
    public function options(Request $request, GenerateVerificationOptions $generate): JsonResponse
    {
        $user = SecondFactor::challenged($request);

        if ($user === null || ! $user->passkeys()->exists()) {
            return response()->json(['message' => __('Sign in again to go on.')], 409);
        }

        $options = $generate($user);

        // The key the package's verification request reads the challenge back from.
        $request->session()->put('passkey.verification_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function store(PasskeyVerificationRequest $request, VerifyPasskey $verify): JsonResponse
    {
        $user = SecondFactor::challenged($request);

        if ($user === null) {
            throw ValidationException::withMessages(['credential' => __('Sign in again to go on.')]);
        }

        try {
            $verify($request->credential(), $request->verificationOptions(), $user);
        } catch (InvalidPasskeyException $exception) {
            Audit::access('auth.two-factor-failed', $user, ['method' => 'passkey']);

            throw ValidationException::withMessages(['credential' => $exception->getMessage()]);
        }

        SecondFactor::complete($request, $user);

        return response()->json(['redirect' => redirect()->intended(route('panel.dashboard'))->getTargetUrl()]);
    }
}
