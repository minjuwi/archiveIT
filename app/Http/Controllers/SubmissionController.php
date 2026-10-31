<?php

namespace App\Http\Controllers;

use App\Models\Thesis;
use App\Models\User;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function index(Request $r)
    {
        $theses = Thesis::where('user_id', $r->user()->id)->with('adviser', 'reviews.reviewer')->latest()->get();
        return view('student.index', compact('theses'));
    }

    public function create()
    {
        return view('student.create', ['advisers' => User::where('role', 'faculty')->orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|string|max:255',
            'department' => 'required|string|max:60',
            'school_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'research_type' => 'required|in:Thesis,Capstone',
            'authors' => 'required|string|max:255',
            'adviser_id' => 'required|exists:users,id',
            'abstract' => 'required|string',
            'keywords' => 'nullable|string|max:255',
            'manuscript' => 'required|file|mimes:pdf|max:20480',
        ]);
        $d['file_path'] = $r->file('manuscript')->store('manuscripts');
        unset($d['manuscript']);
        Thesis::create($d + ['user_id' => $r->user()->id]);

        return redirect()->route('submissions.index')->with('ok', 'Submitted. Your adviser has been notified in their review list.');
    }
}
