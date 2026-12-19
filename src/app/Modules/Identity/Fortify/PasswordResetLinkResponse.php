<?php

namespace App\Modules\Identity\Fortify;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The same answer whether or not a reset link was sent (L1).
 *
 * Fortify answers "We can't find a user with that email address." for an
 * unknown email, which reveals who has an account. This response replaces
 * both the successful and the failed answer, so the form never tells.
 */
class PasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public const MESSAGE = 'If an account exists for that email, we have sent a password reset link.';

    public function toResponse($request): Response
    {
        return $request->wantsJson()
            ? new JsonResponse(['message' => __(self::MESSAGE)])
            : back()->with('status', __(self::MESSAGE));
    }
}
