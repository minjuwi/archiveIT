<?php

namespace Tests\Unit;

use App\Services\KeywordPicker;
use PHPUnit\Framework\TestCase;

/**
 * ArchiveIT picks each paper's keywords from its title and abstract. Expected keywords are worked out by hand:
 * score = (3 x times in the title + times in the abstract) x (ln((papers + 1) / (papers with the word + 1)) + 1),
 * best 5 first; on a tie the longer word wins, then the word that comes first.
 */
class KeywordPickerTest extends TestCase
{
    public function test_title_words_count_more_rare_words_count_more_and_names_keep_their_capitals(): void
    {
        // 4 papers: "monitoring" and "farmer" are in 2 of them, the other words in 1.
        $df = ['rice' => 1, 'price' => 1, 'monitoring' => 2, 'farmer' => 2, 'check' => 1, 'daily' => 1, 'send' => 1, 'alert' => 1, 'android' => 1];

        // price 5 x 1.92 = 9.58, rice 4 x 1.92 = 7.66, monitoring 3 x 1.51 = 4.53, farmers 2 x 1.51 = 3.02,
        // then a tie at 1.92 (check, daily, send, alerts, Android) that the longest word wins. "App" and "the" are filler.
        $this->assertSame(
            ['price', 'rice', 'monitoring', 'farmers', 'Android'],
            array_values(KeywordPicker::pick('Rice Price Monitoring App', 'Farmers check rice prices daily. The app sends price alerts to farmers on Android.', $df, 4)),
        );
    }

    public function test_a_title_repeated_in_the_abstract_does_not_make_its_words_names(): void
    {
        // store 3 + 1 + 1 = 5; inventory, management, retail 3 + 1 = 4 (longer first); then Pampanga wins the tie at 1.
        // The capitals of the repeated title are not names; "Pampanga", alone in mid-sentence, is.
        $this->assertSame(
            ['store', 'management', 'inventory', 'retail', 'Pampanga'],
            array_values(KeywordPicker::pick(
                'Inventory Management for Small Retail Stores',
                'This study presents Inventory Management for Small Retail Stores, built with Flutter for store owners in Pampanga.',
                [], 1,
            )),
        );
    }

    public function test_a_word_found_in_many_papers_counts_less(): void
    {
        // All three are title words (3 each): "solar" is in 5 of 6 papers, so it comes last.
        $this->assertSame(['dryer', 'crop', 'solar'], array_values(KeywordPicker::pick('Solar Crop Dryer', null, ['solar' => 5, 'crop' => 1, 'dryer' => 1], 6)));
    }

    public function test_without_an_abstract_the_title_is_used_and_filler_and_numbers_are_skipped(): void
    {
        // Every title word scores the same, so longer words win; "Effectiveness", "of", "Based", "in", "to" and "3" are skipped.
        $this->assertSame(
            ['mathematics', 'learning', 'teaching', 'grade', 'pupils'],
            array_values(KeywordPicker::pick('Effectiveness of Game-Based Learning in Teaching Mathematics to Grade 3 Pupils', '', [], 1)),
        );
    }
}
