<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** The submission and review pages answer 404 while ARCHIVEIT_SUBMISSIONS is off. */
class EnsureSubmissionsEnabled
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(config('archiveit.submissions'), 404);

        return $next($request);
    }
}
