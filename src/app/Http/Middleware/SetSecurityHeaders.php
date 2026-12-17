<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response of the application (M4).
 */
class SetSecurityHeaders
{
    /**
     * @var array<string, string>
     */
    private const HEADERS = [
        // No other site may show our pages in a frame (clickjacking).
        // X-Frame-Options for older browsers, frame-ancestors for current ones.
        'X-Frame-Options' => 'DENY',
        'Content-Security-Policy' => "frame-ancestors 'none'",
        // The browser must trust the Content-Type and not guess it.
        'X-Content-Type-Options' => 'nosniff',
        // Links to other sites do not reveal our URLs (e.g. /secrets/42).
        'Referrer-Policy' => 'same-origin',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
