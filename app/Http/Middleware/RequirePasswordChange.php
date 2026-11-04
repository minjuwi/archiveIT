<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Someone who signed in with a weak password (e.g. the old default "password") must pick a new one before anything else. */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ($request->session()->get('must_change_password') || $request->user()->must_change_password)
            && ! $request->routeIs('account.password', 'account.password.update', 'logout')) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'Change your password first.'], 403)
                : redirect()->route('account.password');
        }

        return $next($request);
    }
}
