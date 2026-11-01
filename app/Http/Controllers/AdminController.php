<?php

namespace App\Http\Controllers;

use App\Models\Paper;
use App\Models\Program;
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
        ]);
        $disk = config('archiveit.pdf_disk');
        $attrs = collect($data)->only(['type', 'title', 'adviser', 'year', 'program_id', 'abstract'])->all();
        $attrs['published'] = $request->boolean('published');
        $attrs['title_key'] = Paper::titleKey($attrs['title']);
        $wasPublished = (bool) $paper?->published;

        if ($request->hasFile('pdf')) {
            if ($paper?->pdf_path) {
                Storage::disk($disk)->delete($paper->pdf_path);
            }
            $attrs['full_text'] = PdfText::fromPath($request->file('pdf')->getRealPath());
            if (blank($attrs['abstract'] ?? null) && $attrs['full_text']) {
                $attrs['abstract'] = PdfText::abstract($attrs['full_text']); // admin left it empty: use the PDF's abstract
            }
            $attrs['pdf_path'] = $request->file('pdf')->store('papers', $disk);
        }

        DB::transaction(function () use (&$paper, $attrs, $data, $request) {
            $paper = $paper ? tap($paper)->update($attrs) : Paper::create($attrs);
            $paper->syncNames($data['authors'], $data['keywords'] ?? '');
            $paper->cites()->sync(array_values(array_diff($request->input('cites', []), [$paper->id])));
            $paper->autoCite();
        });

        if ($paper->published && ! $wasPublished) {
            $paper->notifyAlerts();
        }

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
        Program::create(['name' => $name, 'slug' => Str::slug($name)]);

        return back()->with('status', 'Program added.');
    }

    public function deleteProgram(Program $program)
    {
        $program->delete(); // papers keep existing; program_id becomes null

        return back()->with('status', 'Program deleted.');
    }
}
