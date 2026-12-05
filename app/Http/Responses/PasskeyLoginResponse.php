<?php

namespace App\Http\Responses;

use App\Auth\SecondFactor;
use Illuminate\Http\JsonResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * A passkey verified with the fingerprint, the face or the PIN of the device is two factors at once:
 * no second step after it.
 */
class PasskeyLoginResponse implements PasskeyLoginResponseContract
{
    public function toResponse($request): Response
    {
        $request->session()->put(SecondFactor::PASSED, true);

        $target = redirect()->intended(route('panel.dashboard'))->getTargetUrl();

        return $request->wantsJson() ? new JsonResponse(['redirect' => $target]) : redirect()->to($target);
    }
}
