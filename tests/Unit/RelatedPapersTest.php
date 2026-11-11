<?php

namespace Tests\Unit;

use App\Services\RelatedPapers;
use PHPUnit\Framework\TestCase;

/**
 * "Related articles" compares papers by their words: weight = (3 x times in the title + times in the abstract) x rarity,
 * score = 100 x cosine of the two papers' weights. Worked out by hand with every word equally rare (in 1 of 10 papers).
 */
class RelatedPapersTest extends TestCase
{
    public function test_papers_are_scored_by_shared_words_and_weak_matches_are_left_out(): void
    {
        $others = [
            7 => ['Rice Price Alerts', 'Farmers get rice price alerts.'],   // rice 4 x 4 + price 4 x 4 + farmers 1 x 1 = 33 -> 71
            8 => ['Watch Repair Shop', null],                                // only "watch" (1 x 3) -> 9, under 10
            9 => ['Library Book Tracker', 'Students borrow books.'],        // nothing in common -> 0
        ];
        $papersWith = array_fill_keys(['rice', 'price', 'monitoring', 'farmer', 'watch', 'alert', 'get', 'repair', 'shop', 'library', 'book', 'tracker', 'student', 'borrow'], 1);

        $this->assertSame([7 => 71], RelatedPapers::scores('Rice Price Monitoring', 'Farmers watch rice prices.', $others, $papersWith, 10));
    }
}
