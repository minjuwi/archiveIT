<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Keyword;
use App\Models\Paper;
use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    public function home()
    {
        $pub = fn ($q) => $q->published();
        return view('home', [
            'latest' => Paper::published()->with(['authors', 'program'])->latestFirst()->limit(4)->get(),
            'popular' => Keyword::whereHas('papers', $pub)->withCount(['papers' => $pub])->orderByDesc('papers_count')->orderBy('name')->limit(5)->get(),
            'topAuthors' => Author::whereHas('papers', $pub)->withCount(['papers' => $pub])->orderByDesc('papers_count')->orderBy('name')->limit(6)->get(),
        ]);
    }

    private function list(string $heading, ?string $sub, ?Builder $q = null, string $term = '')
    {
        $papers = ($q ?? Paper::query())->published()->with(['authors', 'program'])->latestFirst()->paginate(15)->withQueryString();
        return view('browse', compact('heading', 'sub', 'papers', 'term'));
    }

    public function all() { return $this->list('All papers', 'Every thesis and capstone project in the repository.'); }

    public function search(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        return $this->list($term ? "Results for “{$term}”" : 'Search', null, $term ? Paper::search($term) : null, $term);
    }

    public function type(string $type)
    {
        $h = $type === 'thesis' ? 'Theses' : 'Capstone projects';
        return $this->list($h, 'Published ' . strtolower($h) . ' from the campus.', Paper::where('type', $type));
    }

    public function year(int $year) { return $this->list("Papers from {$year}", null, Paper::where('year', $year)); }

    public function program(string $slug)
    {
        $p = Program::where('slug', $slug)->firstOrFail();
        return $this->list($p->name, 'Papers from this program.', Paper::where('program_id', $p->id));
    }

    public function keyword(string $slug)
    {
        $k = Keyword::where('slug', $slug)->firstOrFail();
        return $this->list("Keyword: {$k->name}", null, Paper::whereHas('keywords', fn ($q) => $q->where('keywords.slug', $slug)));
    }

    public function author(string $slug)
    {
        $a = Author::where('slug', $slug)->whereHas('papers', fn ($q) => $q->published())->firstOrFail();
        return $this->list($a->name, 'Papers by this author.', Paper::whereHas('authors', fn ($q) => $q->where('authors.slug', $slug)));
    }

    public function authors()
    {
        $pub = fn ($q) => $q->published();
        return view('authors', ['authors' => Author::whereHas('papers', $pub)->withCount(['papers' => $pub])->orderBy('name')->get()]);
    }

    private function visible(Paper $paper): Paper
    {
        abort_unless($paper->published || auth()->user()?->isAdmin(), 404);
        return $paper;
    }

    public function show(Paper $paper)
    {
        return view('paper', ['paper' => $this->visible($paper)->load(['authors', 'keywords', 'program'])]);
    }

    public function pdf(Paper $paper)
    {
        $this->visible($paper);
        abort_unless($paper->pdf_path, 404);
        return Storage::disk(config('archiveit.pdf_disk'))->response($paper->pdf_path, Str::slug($paper->title) . '.pdf', ['Content-Type' => 'application/pdf']);
    }
}
