<?php

namespace App\Services;

use App\Models\Paper;

/**
 * "Related articles": the published papers whose title and abstract share the most important words with a paper,
 * best first. Words are weighed as for the keywords (KeywordPicker::weights: title words count 3 times, rare
 * words count more) and two papers are compared by the cosine of their weights, so no keyword has to be shared.
 */
class RelatedPapers
{
    /**
     * Match score (0-100) from which a paper is listed. Set on the sample papers: the same topic scored 24-68,
     * sharing one ordinary word ("monitoring", "management") 10-16, nothing in common 0-9.
     */
    public const MIN = 10;
    public const LIMIT = 10;

    /** Ids of the published papers related to $paper, best first. */
    public static function for(Paper $paper): array
    {
        $others = Paper::published()->whereKeyNot($paper->id)->latestFirst()->get(['id', 'title', 'abstract'])
            ->mapWithKeys(fn (Paper $p) => [$p->id => [$p->title, $p->abstract]])->all();
        [$papersWith, $total] = KeywordPicker::corpus();

        return array_keys(self::scores((string) $paper->title, $paper->abstract, $others, $papersWith, $total));
    }

    /**
     * [id => score 0-100] for the $others ([id => [title, abstract]]) like the given paper: best first, from MIN up,
     * at most LIMIT. Equal scores keep the order of $others.
     */
    public static function scores(string $title, ?string $abstract, array $others, array $papersWith, int $total): array
    {
        $length = fn (array $weights) => sqrt(array_sum(array_map(fn ($w) => $w * $w, $weights)));
        $mine = KeywordPicker::weights($title, $abstract, $papersWith, $total);
        $myLength = $length($mine);
        $scores = [];
        foreach ($others as $id => [$otherTitle, $otherAbstract]) {
            $theirs = KeywordPicker::weights((string) $otherTitle, $otherAbstract, $papersWith, $total);
            $shared = 0.0;
            foreach (array_intersect_key($mine, $theirs) as $stem => $weight) {
                $shared += $weight * $theirs[$stem];
            }
            $score = $shared > 0 ? (int) round(100 * $shared / ($myLength * $length($theirs))) : 0;
            if ($score >= self::MIN) {
                $scores[$id] = $score;
            }
        }
        arsort($scores);

        return array_slice($scores, 0, self::LIMIT, true);
    }
}
