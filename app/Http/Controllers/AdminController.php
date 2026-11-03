<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Paper;
use App\Models\Program;
use App\Services\PaperUpload;
use App\Services\PdfText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function papers(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $papers = Paper::with('authors')
            ->when($term !== '', fn ($q) => $q->whereRaw('LOWER(papers.title) LIKE ?', [Paper::needle($term)]))
            ->latestFirst()->paginate(20)->withQueryString();

        return view('admin.papers', compact('papers', 'term'));
    }

    public function form(?Paper $paper = null)
    {
        return view('admin.form', [
            'paper' => $paper?->load(['authors', 'keywords', 'cites']),
            'allPapers' => Paper::orderBy('title')->get(['id', 'title', 'year']),
            'programs' => Program::orderBy('name')->get(),
        ]);
    }

    public function save(Request $request, ?Paper $paper = null)
    {
        $data = $request->validate([
            'type' => 'required|in:thesis,capstone',
            'title' => 'required|string|max:255',
            'authors' => 'required|string',
            'adviser' => 'nullable|string|max:255',
            'year' => 'required|integer|between:1900,2100',
            'program_id' => 'nullable|integer|exists:programs,id',
            'abstract' => 'nullable|string',
            'keywords' => 'nullable|string',
            'pdf' => 'nullable|file|mimes:pdf|max:20480',
            'cites' => 'nullable|array',
            'cites.*' => 'integer|exists:papers,id',
            'access' => 'nullable|in:public,members,private',
            'embargo_until' => 'nullable|date',
        ]);
        $attrs = collect($data)->only(['type', 'title', 'adviser', 'year', 'program_id', 'abstract', 'access', 'embargo_until'])->all();
        $attrs['published'] = $request->boolean('published');
        $attrs['title_key'] = Paper::titleKey($attrs['title']);
        // The checkbox wins: ticking it publishes, unticking a published paper takes it down.
        if ($attrs['published']) {
            $attrs['status'] = 'published';
            $attrs['published_at'] = $paper?->published_at ?? now();
        } elseif (! $paper || $paper->status === 'published') {
            $attrs['status'] = $paper?->submitted_by ? 'approved' : 'draft';
        }
        if ($request->hasFile('pdf')) {
            $attrs += PaperUpload::attrs($request->file('pdf'), $paper, $attrs); // empty abstract: taken from the PDF
        }
        $isNew = ! $paper;

        DB::transaction(function () use (&$paper, $attrs, $data, $request) {
            $paper = $paper ? tap($paper)->update($attrs) : Paper::create($attrs);
            $paper->syncNames($data['authors'], $data['keywords'] ?? '');
            $paper->cites()->sync(array_values(array_diff($request->input('cites', []), [$paper->id])));
            $paper->autoCite();
        });
        if ($request->hasFile('pdf')) {
            PaperUpload::checkSimilarity($paper);
        }
        $action = match (true) {
            $isNew => 'paper.created',
            $paper->wasChanged('published') => $paper->published ? 'paper.published' : 'paper.unpublished',
            default => 'paper.updated',
        };
        AuditLog::record($action, $paper, $paper->title);

        return redirect()->route('admin.papers.index')->with('status', 'Paper saved.');
    }

    /** Used by the "Fill abstract from PDF" button on the paper form. */
    public function abstractFromPdf(Request $request)
    {
        $request->validate(['pdf' => 'required|file|mimes:pdf|max:20480']);
        if (! class_exists(\Smalot\PdfParser\Parser::class)) {
            return response()->json(['ok' => false, 'message' => 'The PDF reader is not installed. Run: composer require smalot/pdfparser']);
        }
        $abstract = PdfText::abstract(PdfText::fromPath($request->file('pdf')->getRealPath()));

        return response()->json($abstract
            ? ['ok' => true, 'abstract' => $abstract]
            : ['ok' => false, 'message' => 'No abstract was found in this PDF. Please type it in.']);
    }

    public function destroy(Paper $paper)
    {
        if ($paper->pdf_path) {
            Storage::disk(config('archiveit.pdf_disk'))->delete($paper->pdf_path);
        }
        AuditLog::record('paper.deleted', $paper, $paper->title);
        $paper->delete();

        return redirect()->route('admin.papers.index')->with('status', 'Paper deleted.');
    }

    public function programs()
    {
        return view('admin.programs', ['programs' => Program::withCount('papers')->orderBy('name')->get()]);
    }

    public function addProgram(Request $request)
    {
        $request->validate(['name' => ['required', 'string', 'max:255', function ($a, $v, $fail) {
            if (Program::whereRaw('LOWER(name) = ?', [mb_strtolower(trim($v))])->exists() || Program::where('slug', Str::slug($v))->exists()) {
                $fail('That program is already listed.');
            }
        }]], ['name.required' => 'Enter a program name.']);
        $name = trim($request->input('name'));
        AuditLog::record('program.created', Program::create(['name' => $name, 'slug' => Str::slug($name)]), $name);

        return back()->with('status', 'Program added.');
    }

    public function deleteProgram(Program $program)
    {
        AuditLog::record('program.deleted', $program, $program->name);
        $program->delete(); // papers keep existing; program_id becomes null

        return back()->with('status', 'Program deleted.');
    }
}
