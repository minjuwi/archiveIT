<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Paper;
use App\Services\Stats;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'totals' => Stats::totals(),
            'byProgram' => Stats::byProgram(),
            'byYear' => Stats::byYear(),
            'keywords' => Stats::topKeywords(),
            'mostViewed' => Stats::mostViewed(),
            // The librarian's to-do list: incomplete records, newest first.
            'attention' => Paper::needsAttention()->latestFirst()->limit(8)->get(),
            'attentionCount' => Paper::needsAttention()->count(),
            // The audit log is for admins only, so librarians do not get the recent-activity list.
            'recent' => auth()->user()->isAdmin() ? AuditLog::with('user')->latest('id')->limit(8)->get() : collect(),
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
            // No Keywords or Authors filter: keywords are picked automatically and authors are typed with the paper,
            // so they are never an audit entry of their own (a paper's entry covers them).
            'groups' => ['paper' => 'Papers', 'program' => 'Programs', 'user' => 'Users'],
        ]);
    }
}
