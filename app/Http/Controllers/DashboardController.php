<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** /dashboard sends each role to its own start page. */
class DashboardController extends Controller
{
    public function __invoke(Request $r)
    {
        $on = config('archiveit.submissions');

        return redirect()->route(match (true) {
            $r->user()->isStaff() => 'admin.dashboard',
            ! $on => 'library.index',
            default => 'submissions.index',
        });
    }
}
