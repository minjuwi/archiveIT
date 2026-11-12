<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Keyword;
use App\Models\Paper;
use App\Models\Program;
use App\Services\PaperSearch;
use App\Services\Stats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    public function home()
    {
        $pub = fn ($q) => $q->published();
        return view('home', [
            'latest' => Paper::published()->with(['authors', 'program'])->withCount('citedBy')->latestFirst()->limit(6)->get(), // 3 full rows of two
            'trending' => Paper::published()->select('papers.*')
                ->joinSub(Stats::recent(30), 's', 's.paper_id', '=', 'papers.id')
                ->with(['authors', 'program'])->withCount('citedBy')->orderByDesc('s.hits')->limit(4)->get(),
            // "Explore keywords" under the search bar: 5 picked at random on every visit, from the published papers'
            // keywords, so every topic gets a turn (not only the ones most papers share).
            'explore' => Keyword::whereHas('papers', $pub)->inRandomOrder()->limit(5)->get(),
            // No "authors with the most papers": each student writes one thesis or capstone project, so a ranking means nothing.
        ]);
    }

    /** One list page for every browse/search screen. $tools shows the sort + "since" bar. 16 a page: full rows of two. */
    private function list(string $heading, ?string $sub, ?Builder $q = null, array $params = [], bool $tools = false)
    {
        $q = PaperSearch::apply(($q ?? Paper::query())->published(), $params);
        $papers = PaperSearch::sort($q, $params)->with(['authors', 'program'])->withCount('citedBy')->paginate(16)->withQueryString();

        return view('browse', ['heading' => $heading, 'sub' => $sub, 'papers' => $papers, 'term' => $params['q'] ?? '', 'params' => $params, 'tools' => $tools]);
    }

    public function all() { return $this->list('All papers', 'Every thesis and capstone project in the repository.'); }

    public function search(Request $request)
    {
        $params = PaperSearch::params($request);
        $filters = collect($params)->except('sort')->isNotEmpty();
        $heading = ! empty($params['q']) ? "Results for “{$params['q']}”" : ($filters ? 'Search results' : 'Search');

        return $this->list($heading, null, null, $params, true);
    }

    public function advanced(Request $request)
    {
        return view('search.advanced', ['programs' => Program::orderBy('name')->get(), 'params' => PaperSearch::params($request), 'years' => PaperSearch::years()]);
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

    /** Author profile with citation metrics (counted from citations inside this repository). */
    public function author(string $slug)
    {
        $a = Author::where('slug', $slug)->whereHas('papers', fn ($q) => $q->published())->firstOrFail();
        $papers = $a->papers()->published()->with(['authors', 'program'])->withCount('citedBy')->get()
            ->sortBy([['cited_by_count', 'desc'], ['year', 'desc']])->values();

        return view('author', ['a' => $a, 'papers' => $papers, 'm' => Author::metrics($papers)]);
    }

    /**
     * Each published paper's authors together (its thesis or capstone group). Every name opens that author's page.
     * ?q= finds papers with an author whose name has every word typed, in any order ("rhea santos" finds
     * "Santos, Rhea"); ?sort=oldest puts the oldest papers first, ?sort=az sorts A to Z by the first name shown
     * (names show A to Z, surname first), otherwise newest first.
     */
    public function authors(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $sort = in_array($request->query('sort'), ['oldest', 'az'], true) ? $request->query('sort') : 'newest';
        $words = array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($term)) ?: []));

        $papers = Paper::published()->with('authors')
            ->when($words, fn (Builder $q) => $q->whereHas('authors', function (Builder $author) use ($words) {
                foreach ($words as $word) {
                    $author->whereRaw('LOWER(authors.name) LIKE ?', [Paper::needle($word)]);
                }
            }));
        $papers = match ($sort) {
            // By the first name shown: names show A to Z, so that is the alphabetically first author.
            'az' => $papers->orderByRaw('(SELECT MIN(LOWER(a.name)) FROM author_paper ap JOIN authors a ON a.id = ap.author_id WHERE ap.paper_id = papers.id)')->orderBy('papers.title'),
            'oldest' => $papers->orderBy('papers.year')->orderBy('papers.id'),
            default => $papers->latestFirst(),
        };

        return view('authors', ['papers' => $papers->paginate(30)->withQueryString(), 'term' => $term, 'sort' => $sort, 'words' => $words]);
    }

    private function visible(Paper $paper): Paper
    {
        abort_unless($paper->canView(auth()->user()), 404);
        return $paper;
    }

    public function show(Paper $paper)
    {
        $this->visible($paper)->load(['authors', 'keywords', 'program'])->loadCount('citedBy');
        // One view per paper per session, and only for public papers.
        if ($paper->published && ! in_array($paper->id, session('viewed', []))) {
            session()->push('viewed', $paper->id);
            $paper->recordHit('views');
        }
        // "Recently viewed" on My library.
        if ($paper->published && ($user = auth()->user())) {
            DB::table('recent_views')->upsert([['user_id' => $user->id, 'paper_id' => $paper->id, 'viewed_at' => now()]], ['user_id', 'paper_id'], ['viewed_at']);
        }

        return view('paper', [
            'paper' => $paper,
            'versions' => Paper::published()->where('title_key', $paper->title_key)->count(),
            'saved' => auth()->check() && in_array($paper->id, auth()->user()->savedIds()),
        ]);
    }

    public function citedBy(Paper $paper)
    {
        $this->visible($paper);
        return $this->list("Cited by: {$paper->title}", 'Papers in this repository that cite it.', $paper->citedBy()->getQuery());
    }

    public function related(Paper $paper)
    {
        $this->visible($paper);
        return $this->list("Related to: {$paper->title}", 'Papers on the closest topics, best match first.', $paper->relatedQuery());
    }

    public function versions(Paper $paper)
    {
        $this->visible($paper);
        return $this->list("All versions: {$paper->title}", 'Papers with the same title.', Paper::where('title_key', $paper->title_key));
    }

    public function pdf(Paper $paper)
    {
        $this->visible($paper);
        abort_unless($paper->pdf_path, 404);
        $user = auth()->user();
        switch ($paper->pdfLock($user)) {
            case 'login': return redirect()->guest(route('login'));
            case 'embargo': abort(403, 'This PDF is under embargo until ' . $paper->embargo_until->format('F j, Y') . '.');
            case 'private': abort(403, 'This PDF is not available to the public.');
        }
        $disk = Storage::disk(config('archiveit.pdf_disk'));
        $name = Str::slug($paper->title) . '.pdf';
        $download = request()->boolean('download');
        // Only the viewer's Download button (?download=1) is a download; reading the PDF in the viewer is not.
        if ($download && $paper->published && ! $paper->isInsider($user)) {
            $paper->recordHit('downloads');
        }

        return $download
            ? $disk->download($paper->pdf_path, $name)
            : $disk->response($paper->pdf_path, $name, ['Content-Type' => 'application/pdf']);
    }
}
