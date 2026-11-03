<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\Stats;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'totals' => Stats::totals(),
            'daily' => Stats::daily(30),
            'byProgram' => Stats::byProgram(),
            'byYear' => Stats::byYear(),
            'keywords' => Stats::topKeywords(),
            'mostViewed' => Stats::mostViewed(),
            'recent' => AuditLog::with('user')->latest('id')->limit(8)->get(),
        ]);
    }

    public function audit(Request $request)
    {
        $action = (string) $request->query('action', '');
        $logs = AuditLog::with('user')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', addcslashes($action, '%_') . '%'))
            ->latest('id')->paginate(40)->withQueryString();

        return view('admin.audit', [
            'logs' => $logs,
            'action' => $action,
            'groups' => ['paper' => 'Papers', 'submission' => 'Submissions', 'review' => 'Reviews', 'program' => 'Programs', 'keyword' => 'Keywords', 'author' => 'Authors', 'user' => 'Users', 'import' => 'Imports'],
        ]);
    }
}
