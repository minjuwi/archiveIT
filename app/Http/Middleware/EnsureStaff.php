<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** The admin panel's collection pages: admins and librarians. (Users and the audit log also need EnsureAdmin.) */
class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }
        abort_unless($user->isStaff(), 403);

        return $next($request);
    }
}
