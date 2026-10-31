<?php

namespace App\Http\Controllers;

use App\Models\Thesis;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $r)
    {
        return redirect()->route(match ($r->user()->role) {
            'student' => 'student.dashboard',
            'admin' => 'admin.dashboard',
            default => 'reviews.index',
        });
    }

    public function student(Request $r)
    {
        $theses = Thesis::where('user_id', $r->user()->id)->with('adviser')->latest()->get();
        return view('student.dashboard', compact('theses'));
    }

    public function admin()
    {
        $counts = Thesis::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        return view('admin.dashboard', [
            'counts' => $counts,
            'total' => $counts->sum(),
            'recent' => Thesis::with('adviser')->latest()->take(8)->get(),
        ]);
    }
}
