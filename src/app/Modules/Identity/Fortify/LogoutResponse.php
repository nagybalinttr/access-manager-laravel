<?php

namespace App\Modules\Identity\Fortify;

use Inertia\Inertia;
use Laravel\Fortify\Http\Responses\LogoutResponse as FortifyLogoutResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify's logout response, extended to clear the Inertia history.
 *
 * Secret pages are stored encrypted in the browser history. Clearing it
 * deletes the key from the browser, so after logout the Back button cannot
 * show a decrypted secret again.
 */
class LogoutResponse extends FortifyLogoutResponse
{
    public function toResponse($request): Response
    {
        // Fortify has already invalidated the session, so the flag goes into
        // the new session and is sent with the next page.
        Inertia::clearHistory();

        return parent::toResponse($request);
    }
}
