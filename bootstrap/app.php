<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Needed by the role:student routes
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'submissions' => \App\Http\Middleware\EnsureSubmissionsEnabled::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);        // every response, including 404s
        $middleware->web(prepend: [\App\Http\Middleware\ApplySiteSettings::class]); // admin Settings page, before anything reads them
        $middleware->web(append: [\App\Http\Middleware\EnsureAccountActive::class, \App\Http\Middleware\RequirePasswordChange::class]);

        // The scheduled-job URL is called by GitHub Actions, not a browser form, so it has no CSRF token; CRON_SECRET guards it.
        $middleware->validateCsrfTokens(except: ['cron/*']);
        // A new password signs out every other browser that was signed in with the old one.
        $middleware->authenticateSessions();
        // Signed-in users who open the sign-in or register page go to their start page instead.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isStaff() ? route('admin.dashboard') : route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A form left open longer than the session lasts: go back and say so, instead of the bare "419 Page Expired" page.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Your session expired. Reload the page and try again.'], 419);
            }
            if ($request->routeIs('logout')) {
                return redirect()->route('home'); // the session is already gone, so they are signed out anyway
            }

            return redirect()->back()
                ->withInput(Arr::except($request->input(), ['_token', 'password', 'password_confirmation', 'current_password']))
                ->with('status', 'This page was open too long, so that was not saved. Please try again.');
        });
    })->create();
