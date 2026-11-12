<?php

namespace App\Services;

use App\Models\Paper;

/**
 * ArchiveIT picks each paper's keywords itself, from its title and abstract; staff no longer type them.
 * A word scores (3 x times in the title + times in the abstract) x how rare it is among all papers (a TF-IDF
 * weight), so a word most papers have ("system", "students") counts less.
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

    /**
     * [in how many papers each word and each two-word pair ("front desk") appears, how many papers there are],
     * from every paper's title and abstract.
     */
    public static function corpus(): array
    {
        $papersWith = [];
        $total = 0;
        foreach (Paper::query()->select(['id', 'title', 'abstract'])->cursor() as $paper) {
            $total++;
            $found = [];
            foreach ([(string) $paper->title, (string) $paper->abstract] as $text) { // no pair across title and abstract
                $previous = null;
                foreach (self::tokens($text) as [$stem, , , , $joined]) {
                    $found[$stem] = true;
                    if ($joined && $previous !== null) {
                        $found["{$previous} {$stem}"] = true;
                    }
                    $previous = $stem;
                }
            }
            foreach (array_keys($found) as $key) {
                $papersWith[$key] = ($papersWith[$key] ?? 0) + 1;
            }
        }

        return [$papersWith, $total];
    }

    /**
     * Up to LIMIT keywords, best first, as [key => keyword]. The key is the word's stem, or two stems for a two-word
     * keyword ("front desk"), so "farmers" and "farmer" are one keyword; the keyword is written as the paper writes
     * it, in small letters unless it is a name ("Android", "IoT").
     *
     * Two words side by side become one keyword when they appear together twice in the paper (the title counts)
     * or in at least two papers; they are then not used on their own, and an overlapping pair ("flood early" in
     * "Flood Early Warning") is dropped. Pairs are scored like words; on a tie the longer keyword wins.
     *
     * @param array<string, int> $papersWith in how many papers each stem and pair appears
     */
    public static function pick(string $title, ?string $abstract, array $papersWith, int $total): array
    {
        $words = [];
        $pairs = [];
        $at = 0; // position of each word in the title, then the abstract
        $titleWords = array_flip(array_column(self::tokens($title), 0));
        foreach ([[$title, 3, false], [(string) $abstract, 1, true]] as [$text, $weight, $inSentences]) {
            $previous = null;
            foreach (self::tokens($text) as [$stem, $word, $sentenceStart, $capitalNeighbour, $joined]) {
                $words[$stem] ??= ['count' => 0, 'first' => $at, 'firstForm' => $word, 'forms' => [], 'name' => null];
                $words[$stem]['count'] += $weight;
                if ($word === mb_strtolower($word)) {
                    $words[$stem]['forms'][$word] = ($words[$stem]['forms'][$word] ?? 0) + 1;   // an ordinary word
                } elseif (preg_match('/\p{Lu}/u', mb_substr($word, 1))
                    || ($inSentences && ! $sentenceStart && ! $capitalNeighbour && ! isset($titleWords[$stem]))) {
                    // A name: "IoT", "QR", or a capital alone in mid-sentence ("on Android"). Not the capitals of
                    // the title repeated in the abstract ("presents Inventory Management for Small Retail Stores").
                    $words[$stem]['name'] ??= $word;
                }
                if ($joined && $previous !== null) {
                    $pair = "{$previous} {$stem}";
                    $pairs[$pair] ??= ['count' => 0, 'times' => 0, 'first' => $at - 1, 'parts' => [$previous, (string) $stem], 'at' => []];
                    $pairs[$pair]['count'] += $weight;
                    $pairs[$pair]['times']++;
                    $pairs[$pair]['at'][] = $at - 1; // this pair covers the words at $at - 1 and $at
                }
                $previous = (string) $stem;
                $at++;
            }
        }

        $ranked = [];
        foreach ($words as $stem => $w) {
            $ranked[] = [(string) $stem, round($w['count'] * self::rarity((string) $stem, $papersWith, $total), 9), $w['first'], null];
        }
        foreach ($pairs as $pair => $p) {
            if ($p['times'] >= 2 || ($papersWith[$pair] ?? 0) >= 2) {
                $ranked[] = [$pair, round($p['count'] * self::rarity($pair, $papersWith, $total), 9), $p['first'], $p];
            }
        }
        usort($ranked, fn ($a, $b) => [$b[1], mb_strlen($b[0]), $a[2]] <=> [$a[1], mb_strlen($a[0]), $b[2]]);

        $keywords = [];
        $inPairs = [];   // words already used inside a two-word keyword
        $covered = [];   // positions of the words those keywords cover
        foreach ($ranked as [$key, , , $pair]) {
            if (count($keywords) >= self::LIMIT) {
                break;
            }
            if ($pair === null) {
                if (! isset($inPairs[$key])) {
                    $keywords[$key] = self::written($words[$key]);
                }
                continue;
            }
            [$first, $second] = $pair['parts'];
            $positions = array_merge($pair['at'], array_map(fn ($i) => $i + 1, $pair['at']));
            if (isset($keywords[$first]) || isset($keywords[$second]) || array_intersect_key(array_flip($positions), $covered)) {
                continue; // one of its words is a keyword already, or it overlaps a chosen pair
            }
            $keywords[$key] = self::written($words[$first]) . ' ' . self::written($words[$second]);
            $inPairs[$first] = $inPairs[$second] = true;
            $covered += array_flip($positions);
        }

        return $keywords;
    }

    /** A word as the paper writes it most often in small letters (on a tie the shorter: "price", not "prices"), a name as written, or else in small letters. */
    private static function written(array $word): string
    {
        if ($forms = $word['forms']) {
            uksort($forms, fn ($x, $y) => [$word['forms'][$y], mb_strlen((string) $x)] <=> [$word['forms'][$x], mb_strlen((string) $y)]);

            return (string) array_key_first($forms);
        }

        return $word['name'] ?? mb_strtolower($word['firstForm']);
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

    /** A word found in few papers weighs more than one most papers have (smoothed, so no weight is ever zero). */
    private static function rarity(string $stem, array $papersWith, int $total): float
    {
        return log(($total + 1) / (($papersWith[$stem] ?? 0) + 1)) + 1;
    }

    /**
     * [stem, the word as written, starts a sentence?, next to another capitalised word in the same sentence?,
     * right after the previous topic word (only spaces or a hyphen between)?] for each topic word of $text;
     * skipped words and numbers are left out (and break a pair: "Grade 3 Pupils" has none).
     */
    private static function tokens(string $text): array
    {
        static $skip;
        $skip ??= array_flip(self::SKIP);
        preg_match_all('/[\p{L}\p{N}]+/u', $text, $m, PREG_OFFSET_CAPTURE);
        $all = $m[0];
        $starts = [];
        $ends = [];
        foreach ($all as $i => [$word, $at]) {
            $starts[$i] = $i === 0 || preg_match('/[.!?]/', substr($text, $ends[$i - 1], $at - $ends[$i - 1])) === 1;
            $ends[$i] = $at + strlen($word);
        }
        // A capital that is more than the start of a sentence ("The" is not one).
        $capital = fn (int $j) => isset($all[$j]) && ! $starts[$j] && preg_match('/^\p{Lu}/u', $all[$j][0]) === 1;

        $tokens = [];
        $kept = null; // the previous topic word
        foreach ($all as $i => [$word, $at]) {
            $lower = mb_strtolower($word);
            $stem = self::stem($lower);
            if (mb_strlen($stem) < 2 || ctype_digit($stem) || isset($skip[$lower]) || isset($skip[$stem])) {
                continue;
            }
            $joined = $kept === $i - 1 && preg_match('/^[\s\x{00A0}-]+$/u', substr($text, $ends[$i - 1], $at - $ends[$i - 1])) === 1;
            $tokens[] = [$stem, $word, $starts[$i], ($capital($i - 1) && ! $starts[$i]) || $capital($i + 1), $joined];
            $kept = $i;
        }

        return $tokens;
    }

    /** "prices" -> "price", "studies" -> "study"; "analysis", "status" and "business" stay as they are. */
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
