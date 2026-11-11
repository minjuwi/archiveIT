<?php

namespace App\Services;

use App\Models\Paper;

/**
 * "Check a title": the published papers whose title and keywords share the most important words with a
 * planned title, so a student can see before title defense whether the topic has been done.
 * Rare words count more than words many titles have ("system", "web-based"): TF-IDF weights compared
 * by cosine similarity. A guide for the student and adviser, not a verdict.
 */
class TitleCheck
{
    /**
     * Match scores (0-100) from which a paper is listed as "Very similar", or listed at all ("Related").
     * Set on the sample papers: titles on the same topic scored 43-81, titles sharing only common
     * words ("web", "system", "school") scored 21-34.
     */
    public const VERY_SIMILAR = 40;
    public const RELATED = 25;

    /** Words that say nothing about the topic. */
    private const FILLER = [
        'a', 'an', 'and', 'or', 'the', 'of', 'for', 'in', 'on', 'at', 'to', 'by', 'with', 'from', 'into', 'as',
        'its', 'their', 'is', 'are', 'be', 'among', 'between', 'through', 'toward', 'via', 'use', 'using', 'study',
    ];

    /**
     * Topic words of a text in the order they appear, keyed by a simple stem so "prices" matches "price":
     * "Monitoring Vegetable Prices" -> ["monitoring" => "monitoring", "vegetable" => "vegetable", "price" => "prices"].
     */
    public static function words(string $text): array
    {
        $words = [];
        foreach (preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $stem = self::stem($word);
            if (mb_strlen($stem) > 1 && ! in_array($stem, self::FILLER, true)) {
                $words[$stem] ??= $word;
            }
        }

        return $words;
    }

    /**
     * Published papers most like $title, best first, scored 0-100, from RELATED up.
     *
     * @return array<int, array{paper: Paper, score: int, words: string[]}> words = the student's words that matched
     */
    public static function matches(string $title, int $limit = 10): array
    {
        $mine = self::words($title);
        if (! $mine) {
            return [];
        }

        $papers = Paper::published()->with(['keywords:id,name', 'program:id,name'])
            ->get(['papers.id', 'papers.title', 'papers.type', 'papers.year', 'papers.program_id']);
        // Each paper's topic words: its title plus its keywords.
        $docs = $papers->mapWithKeys(fn (Paper $p) => [$p->id => array_keys(self::words($p->title . ' ' . $p->keywords->pluck('name')->join(' ')))]);

        // A word found in few papers weighs more than one most titles have.
        $count = $docs->count();
        $papersWith = array_count_values($docs->flatten()->all());
        $weight = fn (string $w) => log(($count + 1) / (($papersWith[$w] ?? 0) + 1)) + 1;
        $length = fn (array $ws) => sqrt(array_sum(array_map(fn ($w) => $weight($w) ** 2, $ws)));
        $myLength = $length(array_keys($mine));

        $found = [];
        foreach ($papers as $paper) {
            $shared = array_intersect(array_keys($mine), $docs[$paper->id]);
            if (! $shared) {
                continue;
            }
            $score = (int) round(100 * array_sum(array_map(fn ($w) => $weight($w) ** 2, $shared)) / ($myLength * $length($docs[$paper->id])));
            if ($score >= self::RELATED) {
                $found[] = ['paper' => $paper, 'score' => $score, 'words' => array_values(array_intersect_key($mine, array_flip($shared)))];
            }
        }
        usort($found, fn ($a, $b) => [$b['score'], $b['paper']->year] <=> [$a['score'], $a['paper']->year]);

        return array_slice($found, 0, $limit);
    }

    /** "prices" -> "price", "studies" -> "study"; "analysis", "status" and "business" stay as they are. Also used by KeywordPicker. */
    public static function stem(string $word): string
    {
        if (mb_strlen($word) > 4 && str_ends_with($word, 'ies')) {
            return mb_substr($word, 0, -3) . 'y';
        }
        if (mb_strlen($word) > 3 && str_ends_with($word, 's') && ! preg_match('/(ss|us|is)$/u', $word)) {
            return mb_substr($word, 0, -1);
        }

        return $word;
    }
}
