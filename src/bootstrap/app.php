<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetSecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global: also covers 404 pages and routes outside the web group.
        $middleware->append(SetSecurityHeaders::class);
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
        $middleware->redirectUsersTo('/categories');
        // Behind Cloudflare and the Synology reverse proxy: the client IP
        // and HTTPS come from their headers. Which proxies are trusted:
        // config/trustedproxy.php. The host and port are not taken from
        // headers: the Host header is used.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        // Log out the user's other sessions when the password changes (M1).
        $middleware->authenticateSessions();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419) {
                return redirect()->route('login')
                    ->with('status', 'Your session has expired. Please log in again.');
            }

            // Error pages in the application's layout. With APP_DEBUG on, Laravel's
            // detailed error page is kept for debugging.
            if (in_array($status, [403, 404, 500, 503], true)
                && ! app()->hasDebugModeEnabled()
                && ! $request->expectsJson()) {
                return Inertia::render('Error', ['status' => $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $response;
        });
    })->create();
