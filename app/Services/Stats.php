<?php

namespace App\Services;

use App\Models\Keyword;
use App\Models\Paper;
use App\Models\Program;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Numbers for the admin dashboard and the "Trending" list, read from papers and paper_stats. */
class Stats
{
    /** paper_id + hits (views + downloads) over the last $days days. */
    public static function recent(int $days): Builder
    {
        return DB::table('paper_stats')
            ->where('day', '>=', now()->subDays($days - 1)->toDateString())
            ->groupBy('paper_id')
            ->select('paper_id', DB::raw('SUM(views) + SUM(downloads) AS hits'));
    }

    /** One row per day for the last $days days (missing days filled with zero). */
    public static function daily(int $days): Collection
    {
        $rows = DB::table('paper_stats')
            ->where('day', '>=', now()->subDays($days - 1)->toDateString())
            ->groupBy('day')
            ->select('day', DB::raw('SUM(views) AS views'), DB::raw('SUM(downloads) AS downloads'))
            ->get()->keyBy(fn ($r) => substr((string) $r->day, 0, 10));

        return collect(range($days - 1, 0))->map(function ($ago) use ($rows) {
            $d = now()->subDays($ago)->toDateString();

            return ['day' => $d, 'views' => (int) ($rows[$d]->views ?? 0), 'downloads' => (int) ($rows[$d]->downloads ?? 0)];
        });
    }

    public static function totals(): array
    {
        $byStatus = Paper::groupBy('status')->select('status', DB::raw('COUNT(*) AS n'))->pluck('n', 'status');

        return [
            'published' => (int) ($byStatus['published'] ?? 0),
            'pending' => (int) ($byStatus['submitted'] ?? 0),
            'approved' => (int) ($byStatus['approved'] ?? 0),
            'revision' => (int) ($byStatus['revision'] ?? 0),
            'drafts' => (int) ($byStatus['draft'] ?? 0),
            'views' => (int) Paper::sum('views'),
            'downloads' => (int) Paper::sum('downloads'),
        ];
    }

    /** [label => count] of published papers per program, largest first. */
    public static function byProgram(): Collection
    {
        $pub = fn ($q) => $q->published();
        $rows = Program::withCount(['papers' => $pub])->orderByDesc('papers_count')->get()->pluck('papers_count', 'name');
        $none = Paper::published()->whereNull('program_id')->count();

        return $none ? $rows->put('No program', $none) : $rows;
    }

    /** [year => count] of published papers, oldest first. */
    public static function byYear(): Collection
    {
        return Paper::published()->groupBy('year')->orderBy('year')
            ->select('year', DB::raw('COUNT(*) AS n'))->pluck('n', 'year');
    }

    public static function topKeywords(int $limit = 10): Collection
    {
        $pub = fn ($q) => $q->published();

        return Keyword::whereHas('papers', $pub)->withCount(['papers' => $pub])
            ->orderByDesc('papers_count')->orderBy('name')->limit($limit)->get()->pluck('papers_count', 'name');
    }

    public static function mostViewed(int $limit = 8): Collection
    {
        return Paper::published()->orderByDesc('views')->orderByDesc('downloads')->limit($limit)->get(['id', 'title', 'year', 'views', 'downloads']);
    }
}
