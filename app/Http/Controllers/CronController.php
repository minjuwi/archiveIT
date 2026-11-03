<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Scheduled jobs for hosts without a scheduler (Render's free plan sleeps).
 * A daily GitHub Actions workflow calls these with "Authorization: Bearer <CRON_SECRET>".
 */
class CronController extends Controller
{
    public function searchAlerts(Request $request)
    {
        $secret = (string) config('archiveit.cron_secret');
        // Unknown to everyone without the secret, and switched off entirely when no secret is set.
        abort_if($secret === '' || ! hash_equals($secret, (string) $request->bearerToken()), 404);

        $code = Artisan::call('archiveit:search-alerts');

        return response()->json(['ok' => $code === 0, 'output' => trim(Artisan::output())], $code === 0 ? 200 : 500);
    }
}
