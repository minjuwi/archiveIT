<?php

namespace App\Services;

use App\Models\Paper;

/**
 * ArchiveIT picks each paper's keywords itself, from its title and abstract; staff no longer type them.
 * A word scores (3 x times in the title + times in the abstract) x how rare it is among all papers (the same
 * TF-IDF weight "Check a title" uses), so a word most papers have ("system", "students") counts less.
 * The 5 best become the keywords; on a tie the longer word wins (usually the more specific one), then the first.
 */
class KeywordPicker
{
    public const LIMIT = 5;

    /** Words that never make a useful keyword: everyday English, and words every study uses. */
    private const SKIP = [
        'a', 'about', 'above', 'after', 'again', 'against', 'all', 'also', 'always', 'am', 'among', 'an', 'and', 'another', 'any', 'are',
        'as', 'at', 'be', 'because', 'been', 'before', 'being', 'below', 'between', 'both', 'but', 'by', 'can', 'could', 'did', 'do',
        'does', 'done', 'during', 'each', 'either', 'even', 'every', 'few', 'for', 'from', 'further', 'had', 'has', 'have', 'having',
        'he', 'her', 'here', 'his', 'how', 'however', 'i', 'if', 'in', 'into', 'is', 'it', 'its', 'itself', 'just', 'least', 'less',
        'like', 'many', 'may', 'me', 'might', 'more', 'most', 'much', 'must', 'my', 'no', 'nor', 'not', 'now', 'of', 'off', 'often',
        'on', 'once', 'one', 'only', 'onto', 'or', 'other', 'our', 'out', 'over', 'own', 'per', 'same', 'several', 'she', 'should',
        'since', 'so', 'some', 'such', 'than', 'that', 'the', 'their', 'them', 'then', 'there', 'these', 'they', 'this', 'those',
        'though', 'three', 'through', 'thus', 'to', 'too', 'toward', 'towards', 'two', 'under', 'until', 'up', 'upon', 'us', 'very',
        'via', 'was', 'we', 'were', 'what', 'when', 'where', 'whether', 'which', 'while', 'who', 'whom', 'whose', 'why', 'will',
        'with', 'within', 'without', 'would', 'yet', 'you', 'your',
        'study', 'research', 'paper', 'thesis', 'capstone', 'project', 'system', 'app', 'application', 'based', 'use', 'used', 'using',
        'design', 'designed', 'develop', 'developed', 'development', 'implement', 'implemented', 'implementation', 'evaluate',
        'evaluated', 'evaluation', 'assess', 'assessed', 'assessment', 'analysis', 'effect', 'effective', 'effectiveness', 'impact',
        'level', 'factor', 'result', 'finding', 'found', 'show', 'showed', 'shown', 'conclude', 'conclusion', 'method', 'data',
        'survey', 'respondent', 'participant', 'test', 'tested', 'testing', 'rated', 'rating', 'user', 'proposed', 'new', 'make',
        'made', 'help', 'helped', 'allow', 'provide', 'provided', 'need', 'needed', 'improve', 'improved', 'way', 'time', 'local',
        'small', 'large', 'high', 'low', 'good', 'better', 'current', 'existing', 'overall', 'various', 'different', 'significant',
        'significantly', 'said', 'case', 'present', 'presented', 'describe', 'described', 'aim', 'aimed', 'purpose', 'objective',
        'include', 'included', 'including', 'cover', 'covered', 'well', 'able', 'et', 'al', 'percent', 'questionnaire', 'interview',
        'day', 'week', 'month', 'year', 'campus', 'selected', 'build', 'built',
    ];

    /** [in how many papers each word appears, how many papers there are], from every paper's title and abstract. */
    public static function corpus(): array
    {
        $papersWith = [];
        $total = 0;
        foreach (Paper::query()->select(['id', 'title', 'abstract'])->cursor() as $paper) {
            $total++;
            foreach (array_unique(array_column(self::tokens($paper->title . "\n" . $paper->abstract), 0)) as $stem) {
                $papersWith[$stem] = ($papersWith[$stem] ?? 0) + 1;
            }
        }

        return [$papersWith, $total];
    }

    /**
     * Up to LIMIT keywords, best first, as [stem => keyword]. The stem identifies a keyword ("farmers" and "farmer"
     * are one); the keyword is written as the paper writes it, in small letters unless it is a name ("Android", "IoT").
     *
     * @param array<string, int> $papersWith in how many papers each stem appears
     */
    public static function pick(string $title, ?string $abstract, array $papersWith, int $total): array
    {
        $words = [];
        $order = 0;
        $titleWords = array_flip(array_column(self::tokens($title), 0));
        foreach ([[$title, 3, false], [(string) $abstract, 1, true]] as [$text, $weight, $inSentences]) {
            foreach (self::tokens($text) as [$stem, $word, $sentenceStart, $capitalNeighbour]) {
                $words[$stem] ??= ['count' => 0, 'first' => $order++, 'firstForm' => $word, 'forms' => [], 'name' => null];
                $words[$stem]['count'] += $weight;
                if ($word === mb_strtolower($word)) {
                    $words[$stem]['forms'][$word] = ($words[$stem]['forms'][$word] ?? 0) + 1;   // an ordinary word
                } elseif (preg_match('/\p{Lu}/u', mb_substr($word, 1))
                    || ($inSentences && ! $sentenceStart && ! $capitalNeighbour && ! isset($titleWords[$stem]))) {
                    // A name: "IoT", "QR", or a capital alone in mid-sentence ("on Android"). Not the capitals of
                    // the title repeated in the abstract ("presents Inventory Management for Small Retail Stores").
                    $words[$stem]['name'] ??= $word;
                }
            }
        }

        $ranked = [];
        foreach ($words as $stem => $w) {
            $ranked[] = [(string) $stem, round($w['count'] * self::rarity((string) $stem, $papersWith, $total), 9), $w];
        }
        usort($ranked, fn ($a, $b) => [$b[1], mb_strlen($b[0]), $a[2]['first']] <=> [$a[1], mb_strlen($a[0]), $b[2]['first']]);

        $keywords = [];
        foreach (array_slice($ranked, 0, self::LIMIT) as [$stem, , $w]) {
            if ($forms = $w['forms']) {
                // The way the paper writes it most often; on a tie the shorter one ("price" rather than "prices").
                uksort($forms, fn ($x, $y) => [$w['forms'][$y], mb_strlen($x)] <=> [$w['forms'][$x], mb_strlen($y)]);
                $keywords[$stem] = array_key_first($forms);
            } else {
                $keywords[$stem] = $w['name'] ?? mb_strtolower($w['firstForm']);
            }
        }

        return $keywords;
    }

    /** [stem => weight] of a paper's topic words: (3 x times in the title + times in the abstract) x rarity. Used by RelatedPapers. */
    public static function weights(string $title, ?string $abstract, array $papersWith, int $total): array
    {
        $weights = [];
        foreach ([[$title, 3], [(string) $abstract, 1]] as [$text, $weight]) {
            foreach (self::tokens($text) as [$stem]) {
                $weights[$stem] = ($weights[$stem] ?? 0) + $weight;
            }
        }
        foreach ($weights as $stem => $count) {
            $weights[$stem] = $count * self::rarity((string) $stem, $papersWith, $total);
        }

        return $weights;
    }

    /** A word found in few papers weighs more than one most papers have (the same smoothing "Check a title" uses). */
    private static function rarity(string $stem, array $papersWith, int $total): float
    {
        return log(($total + 1) / (($papersWith[$stem] ?? 0) + 1)) + 1;
    }

    /**
     * [stem, the word as written, starts a sentence?, next to another capitalised word in the same sentence?]
     * for each topic word of $text; skipped words and numbers are left out.
     */
    private static function tokens(string $text): array
    {
        static $skip;
        $skip ??= array_flip(self::SKIP);
        preg_match_all('/[\p{L}\p{N}]+/u', $text, $m, PREG_OFFSET_CAPTURE);
        $all = $m[0];
        $starts = [];
        $end = 0;
        foreach ($all as $i => [$word, $at]) {
            $starts[$i] = $i === 0 || preg_match('/[.!?]/', substr($text, $end, $at - $end)) === 1;
            $end = $at + strlen($word);
        }
        // A capital that is more than the start of a sentence ("The" is not one).
        $capital = fn (int $j) => isset($all[$j]) && ! $starts[$j] && preg_match('/^\p{Lu}/u', $all[$j][0]) === 1;

        $tokens = [];
        foreach ($all as $i => [$word]) {
            $lower = mb_strtolower($word);
            $stem = TitleCheck::stem($lower);
            if (mb_strlen($stem) < 2 || ctype_digit($stem) || isset($skip[$lower]) || isset($skip[$stem])) {
                continue;
            }
            $tokens[] = [$stem, $word, $starts[$i], ($capital($i - 1) && ! $starts[$i]) || $capital($i + 1)];
        }

        return $tokens;
    }
}
