<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // The host (alwaysdata, Render, Cloudflare) terminates TLS and forwards the
        // request. Trust only the client IP, scheme and port it reports: never the
        // forwarded host, which an attacker could set to poison generated links.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PORT,
        );

        // Outside local development and tests, only answer to the APP_URL host.
        $middleware->trustHosts();

        $middleware->append(SecurityHeaders::class);

        // Changing a password signs out the account's other sessions.
        $middleware->web(append: [AuthenticateSession::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // An expired form (419): a page left open too long, or reopened with the
        // Back button after signing in or out. Instead of a bare "Page Expired",
        // send people somewhere sensible with a plain message.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }
            if ($request->is('logout')) {
                return redirect()->route('login')->with('status', 'You are signed out.');
            }
            if ($request->is('login')) {
                return redirect()->route('login')->with('status', 'Your session expired. Please sign in again.');
            }

            return redirect()->back(fallback: route('dashboard'))->withInput($request->except('password', 'password_confirmation', 'current_password', '_token'))
                ->with('error', 'This page had expired, so nothing was saved. Please try again.');
        });
    })->create();
