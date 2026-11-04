<?php

namespace App\Http\Middleware;

use App\Services\SiteSettings;
use Closure;
use Illuminate\Http\Request;

/** Puts the choices from Admin > Settings over the .env defaults, first thing on every page. */
class ApplySiteSettings
{
    public function handle(Request $request, Closure $next)
    {
        SiteSettings::apply();

        return $next($request);
    }
}
