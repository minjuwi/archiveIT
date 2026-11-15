<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Paper;
use App\Models\Program;
use App\Models\User;
use App\Services\PaperUpload;
use App\Services\ImageText;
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
        $attention = $request->boolean('attention'); // the dashboard's "Needs attention" link
        $papers = Paper::with('authors')
            ->when($term !== '', fn ($q) => $q->whereRaw('LOWER(papers.title) LIKE ?', [Paper::needle($term)]))
            ->when($attention, fn ($q) => $q->needsAttention())
            ->latestFirst()->paginate(20)->withQueryString();

        return view('admin.papers', compact('papers', 'term', 'attention'));
    }

    /** The whole catalogue as a spreadsheet (CSV, opens in Excel) for the library's inventory. */
    public function report()
    {
        $columns = ['ID', 'Title', 'Type', 'Year', 'Program', 'Authors', 'Adviser', 'Keywords', 'Status', 'Published on',
            'PDF on file', 'Who can open the PDF', 'Embargo until', 'Views', 'Downloads', 'Added on'];

        return response()->streamDownload(function () use ($columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // tells Excel the file is UTF-8, so names like "Muñoz" show correctly
            fputcsv($out, $columns);
            Paper::with(['program', 'authors', 'keywords'])->orderBy('id')->chunk(200, function ($papers) use ($out) {
                foreach ($papers as $p) {
                    fputcsv($out, [
                        $p->id, $p->title, $p->type_label, $p->year, $p->program?->name, $p->authors->pluck('name')->join('; '), $p->adviser,
                        $p->keywords->pluck('name')->join(', '), $p->status_label, $p->published_at?->toDateString(), $p->pdf_path ? 'Yes' : 'No',
                        Paper::ACCESS[$p->effectiveAccess()] ?? $p->effectiveAccess(), $p->embargo_until?->toDateString(),
                        $p->views, $p->downloads, $p->created_at?->toDateString(),
                    ]);
                }
            });
            fclose($out);
        }, 'archiveit-collection-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function form(?Paper $paper = null)
    {
        return view('admin.form', [
            'paper' => $paper?->load(['authors', 'keywords', 'cites']),
            'allPapers' => Paper::with('authors')->orderBy('title')->get(['id', 'title', 'year']), // the "Papers cited" picker searches authors too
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
            'pdf' => 'nullable|file|mimes:pdf|max:20480',
            'cites' => 'nullable|array',
            'cites.*' => 'integer|exists:papers,id',
            'access' => 'nullable|in:public,members,private',
            'embargo_until' => 'nullable|date',
        ]);

        // Same title and year as another paper? Ask before saving a likely duplicate (before the PDF is stored).
        $duplicate = Paper::where('title_key', Paper::titleKey($data['title']))->where('year', $data['year'])
            ->when($paper, fn ($q) => $q->whereKeyNot($paper->id))->first(['id', 'title', 'year', 'status']);
        if ($duplicate && ! $request->boolean('confirm_duplicate')) {
            return back()->withInput($request->except('pdf'))
                ->with('duplicate', ['id' => $duplicate->id, 'title' => $duplicate->title, 'year' => $duplicate->year, 'status' => $duplicate->status_label]);
        }

        $attrs = collect($data)->only(['type', 'title', 'adviser', 'year', 'program_id', 'abstract', 'access', 'embargo_until'])->all();
        $attrs['published'] = $request->boolean('published');
        $attrs['title_key'] = Paper::titleKey($attrs['title']);
        // The checkbox wins: ticking it publishes, unticking a published paper takes it down.
        if ($attrs['published']) {
            $attrs['status'] = 'published';
            $attrs['published_at'] = $paper?->published_at ?? now();
        } elseif (! $paper || $paper->status === 'published') {
            $attrs['status'] = 'draft';
        }
        if ($request->hasFile('pdf')) {
            // array_merge, not +=: the PDF's abstract must replace an empty one (PaperUpload never returns one when it was typed)
            $attrs = array_merge($attrs, PaperUpload::attrs($request->file('pdf'), $paper, $attrs));
        }
        $isNew = ! $paper;

        DB::transaction(function () use (&$paper, $attrs, $data, $request) {
            $paper = $paper ? tap($paper)->update($attrs) : Paper::create($attrs);
            $paper->syncAuthors($data['authors']);
            $paper->pickKeywords(); // from the title and abstract, so after they are saved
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
        $file = $request->file('pdf');
        $text = PdfText::fromPath($file->getRealPath());
        if ($text) {
            $abstract = PdfText::abstract($text);

            return response()->json($abstract
                ? ['ok' => true, 'abstract' => $abstract]
                : ['ok' => false, 'message' => 'No abstract was found in this PDF. Please type it in.']);
        }

        // No text at all: a scanned PDF (pictures of pages). Read it with OCR instead.
        if ($problem = ImageText::sizeProblem($file->getSize())) {
            return response()->json(['ok' => false, 'message' => 'This PDF is a scan with no text, and it is too big to read with OCR. Use “Fill abstract from image” with a photo or screenshot of the abstract page.']);
        }
        set_time_limit(150); // OCR of a scanned PDF can take a while
        try {
            $abstract = ImageText::abstractFrom(ImageText::read($file->getRealPath(), 'scan.pdf'));
        } catch (\RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

        return response()->json($abstract
            ? ['ok' => true, 'abstract' => $abstract, 'ocr' => true]
            : ['ok' => false, 'message' => 'This PDF is a scan. OCR read its first pages but found no abstract there. Use “Fill abstract from image” with a photo of the abstract page.']);
    }

    /** Used by the "Fill abstract from image" button: a photo, scan or screenshot of the abstract page, read with OCR. */
    public function abstractFromImage(Request $request)
    {
        $request->validate(
            ['image' => 'required|file|mimes:jpg,jpeg,png,webp,bmp,gif|max:4096'],
            ['image.mimes' => 'Choose a photo or screenshot (JPG, PNG or WebP).', 'image.max' => 'The image is larger than 4 MB.']
        );
        $file = $request->file('image');
        if ($problem = ImageText::sizeProblem($file->getSize())) {
            return response()->json(['ok' => false, 'message' => $problem]);
        }
        set_time_limit(90);
        try {
            $abstract = ImageText::abstractFrom(ImageText::read($file->getRealPath(), 'abstract.' . $file->extension()));
        } catch (\RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

        return response()->json($abstract
            ? ['ok' => true, 'abstract' => $abstract, 'ocr' => true]
            : ['ok' => false, 'message' => 'No text was found in the image. Try a clearer, well-lit photo of the abstract page.']);
    }

    /** Admins only. Permanent (the PDF is erased too), so the pop-up on Admin > Papers asks for the admin's own password. */
    public function destroy(Request $request, Paper $paper)
    {
        $request->validateWithBag("delete-paper-{$paper->id}", ['current_password' => 'required|current_password'], [
            'current_password.required' => 'Enter your own password to confirm it\'s you.',
            'current_password.current_password' => 'That isn\'t your password.',
        ]);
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

    /**
     * Librarians and admins: fix a program's name (Edit on Admin > Programs). Its papers stay in it, and students who
     * chose it get the new name (they keep the name as text). The web address (slug) stays the same, so links and saved
     * searches keep working.
     */
    public function renameProgram(Request $request, Program $program)
    {
        $data = $request->validateWithBag("edit-program-{$program->id}", ['new_name' => ['required', 'string', 'max:255',
            function ($attribute, $value, $fail) use ($program) {
                if (Program::whereKeyNot($program->id)->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($value))])->exists()) {
                    $fail('That program is already listed.');
                }
            }]], ['new_name.required' => 'Enter a program name.']);
        $old = $program->name;
        $new = trim($data['new_name']);
        if ($new === $old) {
            return back();
        }
        DB::transaction(function () use ($program, $old, $new) {
            $program->update(['name' => $new]);
            User::where('department', $old)->update(['department' => $new]);
            AuditLog::record('program.renamed', $program, "{$old} → {$new}");
        });

        return back()->with('status', 'Program renamed.');
    }

    /** Librarians and admins. The pop-up on Admin > Programs says how many papers lose it, and asks for their password. */
    public function deleteProgram(Request $request, Program $program)
    {
        $request->validateWithBag("delete-program-{$program->id}", ['current_password' => 'required|current_password'], [
            'current_password.required' => 'Enter your own password to confirm it\'s you.',
            'current_password.current_password' => 'That isn\'t your password.',
        ]);
        AuditLog::record('program.deleted', $program, $program->name);
        $program->delete(); // papers keep existing; program_id becomes null

        return back()->with('status', 'Program deleted.');
    }
}
