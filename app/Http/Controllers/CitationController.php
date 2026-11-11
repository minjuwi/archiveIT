<?php

namespace App\Http\Controllers;

use App\Models\Paper;

/** A paper's BibTeX (.bib) or RIS (.ris) file, from its Cite box. (Search results and My library have no export.) */
class CitationController extends Controller
{
    public function paper(Paper $paper, string $format)
    {
        abort_unless($paper->canView(auth()->user()), 404);
        $paper->load(['authors', 'keywords']);

        return response($format === 'bib' ? $paper->bibtex() : $paper->ris(), 200, [
            'Content-Type' => $format === 'bib' ? 'application/x-bibtex; charset=UTF-8' : 'application/x-research-info-systems; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$paper->bibtexKey()}.{$format}\"",
        ]);
    }
}
