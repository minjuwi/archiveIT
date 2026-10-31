<?php

namespace App\Http\Controllers;

use App\Models\Thesis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RepositoryController extends Controller
{
    public function landing(Request $r)
    {
        return $r->user() ? redirect()->route('dashboard') : view('welcome');
    }

    public function index(Request $r)
    {
        $q = Thesis::published();
        // ILIKE = case-insensitive on Postgres/Supabase; LIKE on other databases (e.g. sqlite/mysql)
        $op = $q->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        if ($s = trim((string) $r->q)) {
            $q->where(fn ($w) => $w->where('title', $op, "%$s%")
                ->orWhere('authors', $op, "%$s%")
                ->orWhere('keywords', $op, "%$s%")
                ->orWhere('abstract', $op, "%$s%"));
        }
        foreach (['department', 'school_year', 'research_type'] as $f) {
            if ($r->filled($f)) $q->where($f, $r->input($f));
        }

        return view('repository.index', [
            'theses' => $q->latest('published_at')->paginate(10)->withQueryString(),
            'departments' => Thesis::published()->distinct()->orderBy('department')->pluck('department'),
            'years' => Thesis::published()->distinct()->orderByDesc('school_year')->pluck('school_year'),
        ]);
    }

    public function show(Thesis $thesis, Request $r)
    {
        abort_unless($thesis->canView($r->user()), 404);
        return view('repository.show', compact('thesis'));
    }

    public function download(Thesis $thesis, Request $r)
    {
        abort_unless($thesis->canView($r->user()), 404);
        return Storage::download($thesis->file_path, Str::slug($thesis->title) . '.pdf');
    }
}
