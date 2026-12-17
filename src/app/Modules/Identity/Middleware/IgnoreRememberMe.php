<?php

namespace App\Modules\Identity\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Removes the "remember me" flag from Fortify requests (D7).
 *
 * The UI does not offer "Remember me", but Fortify still reads a manually
 * sent `remember` field on login and registration. A remember cookie would
 * keep the user logged in and bypass the 15-minute inactivity logout.
 */
class IgnoreRememberMe
{
    public function handle(Request $request, Closure $next): Response
    {
        // Form and JSON bodies share this bag; input() also reads the query string.
        $request->request->remove('remember');
        $request->query->remove('remember');

        return $next($request);
    }
}
