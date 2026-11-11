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

        // "rice price" appears twice (title and abstract): (3 + 1) x 2.61 = 10.44, so it comes first and "rice" and
        // "price" are not used alone. Then monitoring 3 x 1.51 = 4.53, farmers 2 x 1.51 = 3.02, and a tie at 1.92
        // (check, daily, send, alerts, Android): the longest word wins, then the first. "App" and "the" are filler.
        $this->assertSame(
            ['rice price', 'monitoring', 'farmers', 'Android', 'check'],
            array_values(KeywordPicker::pick('Rice Price Monitoring App', 'Farmers check rice prices daily. The app sends price alerts to farmers on Android.', $df, 4)),
        );
    }

    public function test_a_title_repeated_in_the_abstract_does_not_make_its_words_names(): void
    {
        // store 3 + 1 + 1 = 5 comes first, so the pair "retail store" is not used. "inventory management" (twice) and
        // the words inventory, management, retail all score 4: the pair is longest, then retail; then Pampanga and
        // Flutter win the tie at 1. The capitals of the repeated title are not names; "Pampanga" and "Flutter",
        // alone in mid-sentence, are.
        $this->assertSame(
            ['store', 'inventory management', 'retail', 'Pampanga', 'Flutter'],
            array_values(KeywordPicker::pick(
                'Inventory Management for Small Retail Stores',
                'This study presents Inventory Management for Small Retail Stores, built with Flutter for store owners in Pampanga.',
                [], 1,
            )),
        );
    }

    public function test_two_words_side_by_side_twice_in_a_paper_become_one_keyword(): void
    {
        // Every word and pair equally rare (1 paper of 1, weight 1). "front desk" (3 + 1 = 4) ties with front, desk and
        // booking but is longest, so it wins and "front" and "desk" are not used alone. "desk booking" and "desk screen"
        // appear once only, so they are not keywords.
        $papersWith = array_fill_keys(['front', 'desk', 'booking', 'inn', 'screen', 'front desk', 'desk booking', 'desk screen'], 1);

        $this->assertSame(
            ['front desk', 'bookings', 'screen', 'inns'],
            array_values(KeywordPicker::pick('Front Desk Booking App', 'Small inns use a front desk screen for bookings.', $papersWith, 1)),
        );
    }

    public function test_of_two_overlapping_pairs_the_longer_wins_and_no_word_is_used_twice(): void
    {
        // A title repeated in the abstract makes "flood early" and "early warning" both appear twice (4 each):
        // "early warning" is longer, so it wins; "flood early" shares its "early" and is dropped; "flood" stays.
        $papersWith = array_fill_keys(['flood', 'early', 'warning', 'river', 'town', 'flood early', 'early warning', 'river town'], 1);

        $this->assertSame(
            ['early warning', 'flood', 'river', 'towns'],
            array_values(KeywordPicker::pick('Flood Early Warning', 'This study presents Flood Early Warning for river towns.', $papersWith, 1)),
        );
    }

    public function test_a_pair_found_in_two_papers_counts_even_once(): void
    {
        // "QR Code" is once in this title but in 2 of 3 papers. All score 3 x 1.29: attendance is longest, then "QR code".
        $this->assertSame(
            ['attendance', 'QR code'],
            array_values(KeywordPicker::pick('QR Code Attendance', null, ['qr' => 2, 'code' => 2, 'attendance' => 2, 'qr code' => 2], 3)),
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
