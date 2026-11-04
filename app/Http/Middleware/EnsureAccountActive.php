<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** An account an admin deactivates is signed out on its very next request, on every device. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->isDeactivated()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'This account has been deactivated.'], 403)
                : redirect()->route('login')->withErrors(['login' => 'This account has been deactivated. Contact the library if you think this is a mistake.']);
        }

        return $next($request);
    }
}
