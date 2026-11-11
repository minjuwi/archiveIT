<?php

namespace App\Services;

use App\Models\Paper;
use Illuminate\Database\Eloquent\Builder;

/** Shared by the search page, and advanced search. */
class PaperSearch
{
    /** The first year the Advanced search "Published from / to year" lists offer; they end at the current year. */
    public const FIRST_YEAR = 2022;

    /** @return int[] FIRST_YEAR up to this year, oldest first. */
    public static function years(): array
    {
        return range(self::FIRST_YEAR, max(self::FIRST_YEAR, now()->year));
    }

    public static function params($input): array
    {
        $get = fn ($k) => is_array($input) ? ($input[$k] ?? null) : $input->query($k, $input->input($k));
        $clean = fn ($v) => is_string($v) ? trim($v) : '';
        $year = fn ($v) => ctype_digit((string) $v) && (int) $v >= 1900 && (int) $v <= 2100 ? (int) $v : null;

        $p = [
            'q' => $clean($get('q')),
            'author' => $clean($get('author')),
            'type' => in_array($get('type'), ['thesis', 'capstone'], true) ? $get('type') : '',
            'program' => $clean($get('program')),
            'from' => $year($get('from')),
            'to' => $year($get('to')),
            'since' => $year($get('since')),
            'sort' => in_array($get('sort'), ['relevance', 'newest', 'oldest'], true) ? $get('sort') : '',
        ];

        return array_filter($p, fn ($v) => $v !== '' && $v !== null);
    }

    public static function apply(Builder $q, array $p): Builder
    {
        if (! empty($p['q'])) {
            $q->search($p['q']);
        }
        if (! empty($p['author'])) {
            $n = Paper::needle($p['author']);
            $q->whereHas('authors', fn ($a) => $a->whereRaw('LOWER(authors.name) LIKE ?', [$n]));
        }
        if (! empty($p['type'])) {
            $q->where('papers.type', $p['type']);
        }
        if (! empty($p['program'])) {
            $q->whereHas('program', fn ($x) => $x->where('programs.slug', $p['program']));
        }
        $from = max($p['from'] ?? 0, $p['since'] ?? 0);
        if ($from) {
            $q->where('papers.year', '>=', $from);
        }
        if (! empty($p['to'])) {
            $q->where('papers.year', '<=', $p['to']);
        }

        return $q;
    }

    public static function sort(Builder $q, array $p): Builder
    {
        $term = $p['q'] ?? '';
        $sort = $p['sort'] ?? ($term !== '' ? 'relevance' : 'newest');

        if ($sort === 'relevance' && $term !== '') {
            $n = Paper::needle($term);
            $q->orderByRaw(
                '(CASE WHEN LOWER(papers.title) LIKE ? THEN 5 ELSE 0 END'
                . ' + CASE WHEN EXISTS (SELECT 1 FROM author_paper ap JOIN authors a ON a.id = ap.author_id WHERE ap.paper_id = papers.id AND LOWER(a.name) LIKE ?) THEN 3 ELSE 0 END'
                . ' + CASE WHEN EXISTS (SELECT 1 FROM keyword_paper kp JOIN keywords k ON k.id = kp.keyword_id WHERE kp.paper_id = papers.id AND LOWER(k.name) LIKE ?) THEN 2 ELSE 0 END'
                . ' + CASE WHEN LOWER(papers.abstract) LIKE ? THEN 2 ELSE 0 END'
                . ' + CASE WHEN LOWER(papers.full_text) LIKE ? THEN 1 ELSE 0 END) DESC',
                [$n, $n, $n, $n, $n]
            );
        }
        if ($sort === 'oldest') {
            return $q->orderBy('papers.year')->orderBy('papers.id');
        }

        return $q->latestFirst();
    }
}
