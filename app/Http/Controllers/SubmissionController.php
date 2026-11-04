<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Paper;
use App\Models\Program;
use App\Models\Review;
use App\Models\User;
use App\Notifications\SubmissionUpdate;
use App\Services\PaperUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Students send their own thesis or capstone in; it becomes public once a librarian (or admin) approves and publishes it. */
class SubmissionController extends Controller
{
    public function index(Request $r)
    {
        $papers = $r->user()->submissions()->with(['reviews.reviewer', 'authors'])->latest()->get();

        return view('submissions.index', compact('papers'));
    }

    public function form(Request $r, ?Paper $paper = null)
    {
        abort_if($paper && ! $paper->editableBy($r->user()), 403);

        return view('submissions.form', [
            'paper' => $paper?->load(['authors', 'keywords', 'reviews.reviewer']),
            'programs' => Program::orderBy('name')->get(),
        ]);
    }

    public function save(Request $r, ?Paper $paper = null)
    {
        abort_if($paper && ! $paper->editableBy($r->user()), 403);
        $data = $r->validate([
            'type' => 'required|in:thesis,capstone',
            'title' => 'required|string|max:255',
            'authors' => 'required|string',
            'adviser' => 'required|string|max:255',
            'year' => 'required|integer|between:1900,2100',
            'program_id' => 'nullable|integer|exists:programs,id',
            'abstract' => 'required|string',
            'keywords' => 'nullable|string',
            'pdf' => [$paper ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:20480'],
            'response' => 'nullable|string|max:5000',
        ], ['adviser.required' => 'Enter your adviser\'s name.', 'pdf.required' => 'Attach your manuscript as a PDF.']);

        $attrs = collect($data)->only(['type', 'title', 'year', 'program_id', 'abstract', 'adviser'])->all() + [
            'title_key' => Paper::titleKey($data['title']),
            'status' => 'submitted',
            'published' => false,
        ];
        if ($r->hasFile('pdf')) {
            $attrs = array_merge($attrs, PaperUpload::attrs($r->file('pdf'), $paper, $attrs));
        }
        $resubmit = $paper !== null;

        DB::transaction(function () use (&$paper, $attrs, $data, $r, $resubmit) {
            $paper = $paper ? tap($paper)->update($attrs) : Paper::create($attrs + ['submitted_by' => $r->user()->id]);
            $paper->syncNames($data['authors'], $data['keywords'] ?? '');
            if ($resubmit) {
                Review::create(['paper_id' => $paper->id, 'reviewer_id' => $r->user()->id, 'decision' => 'submitted', 'comments' => $data['response'] ?? null]);
            }
        });
        if ($r->hasFile('pdf')) {
            PaperUpload::checkSimilarity($paper);
        }
        AuditLog::record($resubmit ? 'submission.resubmitted' : 'submission.created', $paper, $paper->title);
        // Tell the library staff (librarians and admins) there is something to review.
        rescue(fn () => Notification::send(User::whereIn('role', ['librarian', 'admin'])->get(), new SubmissionUpdate($paper, $resubmit ? 'resubmitted' : 'submitted')));

        return redirect()->route('submissions.index')->with('status', $resubmit
            ? 'Your revised paper was sent back to the library for review.'
            : 'Submitted. The library will review it before it is published.');
    }
}
