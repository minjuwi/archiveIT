<?php

namespace App\Http\Controllers;

use App\Models\LibraryFolder;
use App\Models\Paper;
use Illuminate\Http\Request;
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

        return view('library', [
            'papers' => $papers,
            'folders' => $folders,
            'folder' => $folder,
            'searches' => $user->savedSearches()->get(),
        ]);
    }

    public function toggle(Paper $paper)
    {
        abort_unless($paper->published, 404);
        $result = auth()->user()->library()->toggle($paper->id);

        return back()->with('status', count($result['attached']) ? 'Saved to your library.' : 'Removed from your library.');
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
