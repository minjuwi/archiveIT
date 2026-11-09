<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** /dashboard sends each role to its own start page. */
class DashboardController extends Controller
{
    public function __invoke(Request $r)
    {
        return redirect()->route($r->user()->isStaff() ? 'admin.dashboard' : 'library.index');
    }
}
