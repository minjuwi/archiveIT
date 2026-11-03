<?php

namespace App\Services;

use App\Models\Paper;

/**
 * Overlap check for uploaded manuscripts: the share of a paper's 5-word phrases
 * that also appear in another paper's PDF text. Not a plagiarism verdict, a pointer
 * for the reviewer to look closer.
 */
class Similarity
{
    private const N = 5;
    private const MIN_SCORE = 0.05;

    /** Hashed word 5-grams of a text. */
    public static function shingles(?string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) $text), -1, PREG_SPLIT_NO_EMPTY);
        $set = [];
        for ($i = 0, $n = count($words) - self::N; $i <= $n; $i++) {
            $set[crc32(implode(' ', array_slice($words, $i, self::N)))] = true;
        }

        return $set;
    }

    /** Top matches as [{id, title, score}] with score 0..1, highest first. */
    public static function check(Paper $paper, int $limit = 5): array
    {
        $mine = self::shingles($paper->full_text);
        if (count($mine) < 20) {
            return [];
        }
        $hits = [];
        Paper::whereNotNull('full_text')->where('id', '!=', $paper->id)
            ->select(['id', 'title', 'full_text'])->lazyById(50)
            ->each(function ($other) use ($mine, &$hits) {
                $common = count(array_intersect_key($mine, self::shingles($other->full_text)));
                $score = $common / count($mine);
                if ($score >= self::MIN_SCORE) {
                    $hits[] = ['id' => $other->id, 'title' => $other->title, 'score' => round($score, 3)];
                }
            });

        return collect($hits)->sortByDesc('score')->take($limit)->values()->all();
    }
}
