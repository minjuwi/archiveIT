<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Thesis;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    private function authorizeThesis(Request $r, Thesis $thesis): void
    {
        abort_unless($r->user()->role === 'admin' || $thesis->adviser_id === $r->user()->id, 403);
    }

    public function index(Request $r)
    {
        $faculty = $r->user()->role === 'faculty';
        $filter = $r->query('filter', $faculty ? 'pending' : 'all');
        $q = Thesis::with('owner', 'adviser')->latest();
        if ($faculty) $q->where('adviser_id', $r->user()->id);
        if ($filter === 'pending') $q->where('status', 'submitted');
        if ($filter === 'reviewed') $q->where('status', '!=', 'submitted');
        $heading = $faculty ? ($filter === 'reviewed' ? 'Reviewed' : 'Pending Reviews') : 'Manage Submissions';
        return view('review.index', ['theses' => $q->get(), 'heading' => $heading]);
    }

    public function show(Request $r, Thesis $thesis)
    {
        $this->authorizeThesis($r, $thesis);
        return view('review.show', ['thesis' => $thesis->load('reviews.reviewer')]);
    }

    public function decide(Request $r, Thesis $thesis)
    {
        $this->authorizeThesis($r, $thesis);
        $d = $r->validate(['decision' => 'required|in:revision,approved,declined', 'comments' => 'nullable|string']);
        Review::create($d + ['thesis_id' => $thesis->id, 'reviewer_id' => $r->user()->id]);
        $thesis->update(['status' => $d['decision']]);
        return redirect()->route('reviews.index', ['filter' => 'pending'])->with('ok', 'Decision saved.');
    }

    public function publish(Thesis $thesis)
    {
        abort_unless($thesis->status === 'approved', 422);
        $thesis->update(['status' => 'published', 'published_at' => now()]);
        return redirect()->route('reviews.index')->with('ok', 'Published to the public repository.');
    }
}
