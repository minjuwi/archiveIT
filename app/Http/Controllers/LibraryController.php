<?php

namespace App\Http\Controllers;

use App\Models\LibraryFolder;
use App\Models\Paper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $folders = $user->folders()->get();
        $folder = $request->integer('folder') ? $folders->firstWhere('id', $request->integer('folder')) : null;
        abort_if($request->integer('folder') && ! $folder, 404);
        $papers = $user->library()->published()->with(['authors', 'program'])->withCount('citedBy')
            ->when($folder, fn ($q) => $q->where('library_items.folder_id', $folder->id))
            ->orderByPivot('created_at', 'desc')->get();

        $searches = $user->savedSearches()->get()->each(fn ($s) => $s->new_count = $s->newCount());

        return view('library', [
            'papers' => $papers,
            'folders' => $folders,
            'folder' => $folder,
            'searches' => $searches,
            'recent' => $user->recentlyViewed()->published()->limit(8)->get(['papers.id', 'papers.title', 'papers.year']),
        ]);
    }

    public function clearRecent(Request $request)
    {
        DB::table('recent_views')->where('user_id', $request->user()->id)->delete();

        return back()->with('status', 'Your recently viewed list was cleared.');
    }

    /** The saved papers (or one folder) as a ready reference list: APA, MLA or IEEE, to copy or download for the RRL. */
    public function bibliography(Request $request)
    {
        $user = $request->user();
        $folder = $request->integer('folder') ? $user->folders()->findOrFail($request->integer('folder')) : null;
        $style = in_array($request->query('style'), ['apa', 'mla', 'ieee'], true) ? $request->query('style') : 'apa';
        $papers = $user->library()->published()->with(['authors'])
            ->when($folder, fn ($q) => $q->where('library_items.folder_id', $folder->id))
            ->get(['papers.id', 'papers.title', 'papers.type', 'papers.year'])
            // Alphabetical by first author, then year and title, as reference lists are ordered.
            ->sortBy(fn (Paper $p) => mb_strtolower($p->apaAuthors() . ' ' . $p->year . ' ' . $p->title))->values();
        $entries = $papers->map(fn (Paper $p, $i) => [
            'html' => ($style === 'ieee' ? '[' . ($i + 1) . '] ' : '') . $p->$style(true),
            'text' => ($style === 'ieee' ? '[' . ($i + 1) . '] ' : '') . $p->$style(),
        ]);
        $heading = $style === 'mla' ? 'Works Cited' : 'References';
        $name = 'references-' . Str::slug($folder?->name ?? 'my-library') . '-' . $style;

        if ($request->query('download') === 'doc') {
            // An HTML page saved as .doc opens in Word with the italics and hanging indents intact.
            $body = $entries->map(fn ($e) => '<p style="margin:0 0 12pt 0.5in;text-indent:-0.5in;line-height:2">' . $e['html'] . '</p>')->join("\n");
            $doc = "<html><head><meta charset=\"utf-8\"><title>{$heading}</title></head><body style=\"font-family:'Times New Roman';font-size:12pt\">"
                . "<p style=\"text-align:center;font-weight:bold\">{$heading}</p>\n{$body}</body></html>";

            return response($doc, 200, ['Content-Type' => 'application/msword', 'Content-Disposition' => "attachment; filename=\"{$name}.doc\""]);
        }
        if ($request->query('download') === 'txt') {
            return response($heading . "\r\n\r\n" . $entries->pluck('text')->join("\r\n\r\n") . "\r\n", 200, [
                'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"{$name}.txt\"",
            ]);
        }

        return view('library-bibliography', compact('entries', 'folder', 'style', 'heading', 'papers'));
    }

    /**
     * Save / ★ Saved. The page's script asks for JSON, so the page stays where it is and shows a pop-up
     * (layouts/public); without JavaScript the page reloads with the message on top.
     */
    public function toggle(Request $request, Paper $paper)
    {
        abort_unless($paper->published, 404);
        $saved = count(auth()->user()->library()->toggle($paper->id)['attached']) > 0;
        $message = $saved ? 'Saved to your library.' : 'Removed from your library.';

        return $request->expectsJson()
            ? response()->json(['saved' => $saved, 'message' => $message])
            : back()->with('status', $message);
    }

    /** Move a saved paper to a folder and/or change its private note. */
    public function update(Request $request, Paper $paper)
    {
        $user = $request->user();
        $data = $request->validate([
            'folder_id' => ['nullable', 'integer', Rule::exists('library_folders', 'id')->where('user_id', $user->id)],
            'note' => 'nullable|string|max:2000',
        ]);
        abort_unless(in_array($paper->id, $user->savedIds()), 404);
        $user->library()->updateExistingPivot($paper->id, $data);

        return back()->with('status', 'Saved.');
    }

    public function addFolder(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80'], ['name.required' => 'Give the folder a name.']);
        $request->user()->folders()->create($data);

        return back()->with('status', 'Folder created.');
    }

    public function deleteFolder(Request $request, LibraryFolder $folder)
    {
        abort_unless($folder->user_id === $request->user()->id, 404);
        $folder->delete(); // papers stay saved; they just leave the folder

        return redirect()->route('library.index')->with('status', 'Folder deleted. Its papers are still in your library.');
    }
}
