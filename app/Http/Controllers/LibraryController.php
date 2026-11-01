<?php

namespace App\Http\Controllers;

use App\Models\Paper;

class LibraryController extends Controller
{
    public function index()
    {
        $papers = auth()->user()->library()->published()->with(['authors', 'program'])->withCount('citedBy')
            ->orderByPivot('created_at', 'desc')->get();

        return view('library', compact('papers'));
    }

    public function toggle(Paper $paper)
    {
        abort_unless($paper->published, 404);
        $result = auth()->user()->library()->toggle($paper->id);

        return back()->with('status', count($result['attached']) ? 'Saved to your library.' : 'Removed from your library.');
    }
}
