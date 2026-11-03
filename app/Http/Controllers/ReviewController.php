<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Paper;
use App\Models\Review;
use App\Notifications\SubmissionUpdate;
use Illuminate\Http\Request;

/** Advisers review the submissions assigned to them; admins can review any and publish approved ones. */
class ReviewController extends Controller
{
    private function authorizeReview(Request $r, Paper $paper): void
    {
        abort_unless($paper->submitted_by && ($r->user()->isAdmin() || $paper->adviser_id === $r->user()->id), 403);
    }

    public function index(Request $r)
    {
        $user = $r->user();
        $filter = in_array($r->query('filter'), ['pending', 'approved', 'reviewed', 'all'], true) ? $r->query('filter') : 'pending';
        $papers = Paper::whereNotNull('submitted_by')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('adviser_id', $user->id))
            ->when($filter === 'pending', fn ($q) => $q->where('status', 'submitted'))
            ->when($filter === 'approved', fn ($q) => $q->where('status', 'approved'))
            ->when($filter === 'reviewed', fn ($q) => $q->whereIn('status', ['revision', 'declined', 'published']))
            ->with(['submitter', 'adviserUser', 'authors'])->latest('updated_at')->paginate(20)->withQueryString();

        return view('reviews.index', compact('papers', 'filter'));
    }

    public function show(Request $r, Paper $paper)
    {
        $this->authorizeReview($r, $paper);

        return view('reviews.show', ['paper' => $paper->load(['authors', 'keywords', 'program', 'submitter', 'adviserUser', 'reviews.reviewer'])]);
    }

    public function decide(Request $r, Paper $paper)
    {
        $this->authorizeReview($r, $paper);
        abort_if($paper->published, 422, 'This paper is already published.');
        $d = $r->validate([
            'decision' => 'required|in:revision,approved,declined',
            'comments' => 'nullable|required_unless:decision,approved|string|max:5000',
        ], ['comments.required_unless' => 'Tell the student what to change or why it was declined.']);

        Review::create($d + ['paper_id' => $paper->id, 'reviewer_id' => $r->user()->id]);
        $paper->update(['status' => $d['decision']]);
        AuditLog::record("review.{$d['decision']}", $paper, $paper->title);
        rescue(fn () => $paper->submitter?->notify(new SubmissionUpdate($paper, $d['decision'], $d['comments'] ?? null)));

        return redirect()->route('reviews.index')->with('status', 'Decision saved and the student was notified.');
    }

    public function publish(Request $r, Paper $paper)
    {
        abort_unless($r->user()->isAdmin() && $paper->status === 'approved', 403);
        $paper->update(['status' => 'published', 'published' => true, 'published_at' => now()]);
        $paper->autoCite();
        AuditLog::record('paper.published', $paper, $paper->title);
        rescue(fn () => $paper->submitter?->notify(new SubmissionUpdate($paper, 'published')));

        return redirect()->route('papers.show', $paper)->with('status', 'Published to the public repository.');
    }
}
