<?php

namespace App\Services;

use App\Models\Paper;

/**
 * Overlap check for uploaded manuscripts: the share of a paper's 5-word phrases
 * that also appear in another paper's PDF text. Not a plagiarism verdict, a pointer
 * for the reviewer to look closer.
 *
 * Phrases that many papers have (the title page's "in partial fulfillment of the
 * requirements...", standard headings and references) are left out on both sides,
 * so only wording that a few papers share counts.
 */
class Similarity
{
    private const N = 5;
    private const MIN_SCORE = 0.05;
    private const COMMON_IN = 5; // a phrase found in this many other papers is standard wording, not copying

    /** Hashed word 5-grams of a text, without its reference list (papers are meant to share sources). */
    public static function shingles(?string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(self::withoutReferences((string) $text)), -1, PREG_SPLIT_NO_EMPTY);
        $set = [];
        for ($i = 0, $n = count($words) - self::N; $i <= $n; $i++) {
            $set[crc32(implode(' ', array_slice($words, $i, self::N)))] = true;
        }

        return $set;
    }

    /**
     * The text up to its last REFERENCES / BIBLIOGRAPHY heading (written in capitals, as theses do). A heading in the
     * first third of the text is a table of contents entry, so then nothing is cut.
     */
    private static function withoutReferences(string $text): string
    {
        if (preg_match_all('/\b(?:REFERENCES|BIBLIOGRAPHY|LITERATURE CITED)\b/u', $text, $m, PREG_OFFSET_CAPTURE)) {
            $at = end($m[0])[1];
            if ($at > strlen($text) / 3) {
                return substr($text, 0, $at);
            }
        }

        return $text;
    }

    /** Top matches as [{id, title, score}] with score 0..1, highest first. */
    public static function check(Paper $paper, int $limit = 5): array
    {
        $mine = self::shingles($paper->full_text);
        if (count($mine) < 20) {
            return [];
        }
        $shared = [];  // id => [title, the phrases it shares with this paper]
        $foundIn = []; // phrase => how many other papers have it
        Paper::whereNotNull('full_text')->where('id', '!=', $paper->id)
            ->select(['id', 'title', 'full_text'])->lazyById(50)
            ->each(function ($other) use ($mine, &$shared, &$foundIn) {
                $common = array_intersect_key($mine, self::shingles($other->full_text));
                if ($common) {
                    $shared[$other->id] = [$other->title, $common];
                    foreach ($common as $phrase => $_) {
                        $foundIn[$phrase] = ($foundIn[$phrase] ?? 0) + 1;
                    }
                }
            });
        $standard = array_filter($foundIn, fn (int $papers) => $papers >= self::COMMON_IN);
        $own = count($mine) - count($standard);
        if ($own < 20) {
            return [];
        }

        $hits = [];
        foreach ($shared as $id => [$title, $common]) {
            $score = count(array_diff_key($common, $standard)) / $own;
            if ($score >= self::MIN_SCORE) {
                $hits[] = ['id' => $id, 'title' => $title, 'score' => round($score, 3)];
            }
        }

        return collect($hits)->sortByDesc('score')->take($limit)->values()->all();
    }
}
