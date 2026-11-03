<?php

namespace App\Http\Controllers;

use App\Models\Paper;
use App\Services\PaperSearch;
use Illuminate\Http\Request;

/** BibTeX (.bib) and RIS (.ris) files for one paper, a search, or the user's library. */
class CitationController extends Controller
{
    private const MAX = 500;

    private function file($papers, string $format, string $name)
    {
        $body = collect($papers)->map(fn (Paper $p) => $format === 'bib' ? $p->bibtex() : $p->ris())->join($format === 'bib' ? "\n" : '');

        return response($body, 200, [
            'Content-Type' => $format === 'bib' ? 'application/x-bibtex; charset=UTF-8' : 'application/x-research-info-systems; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$name}.{$format}\"",
        ]);
    }

    public function paper(Paper $paper, string $format)
    {
        abort_unless($paper->canView(auth()->user()), 404);

        return $this->file([$paper->load(['authors', 'keywords'])], $format, $paper->bibtexKey());
    }

    public function search(Request $request, string $format)
    {
        $params = PaperSearch::params($request);
        $papers = PaperSearch::sort(PaperSearch::apply(Paper::published(), $params), $params)
            ->with(['authors', 'keywords'])->limit(self::MAX)->get();

        return $this->file($papers, $format, 'archiveit-search');
    }

    public function library(Request $request, string $format)
    {
        $papers = $request->user()->library()->published()
            ->when($request->integer('folder'), fn ($q, $f) => $q->where('library_items.folder_id', $f))
            ->with(['authors', 'keywords'])->limit(self::MAX)->get();

        return $this->file($papers, $format, 'archiveit-library');
    }
}
