<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Under the home page search bar: 5 keywords picked at random on every visit, not the ones most papers have. */
class ExploreKeywordsTest extends TestCase
{
    use RefreshDatabase;

    /** The keyword names listed under the search bar, in order. */
    private function shown(string $html): array
    {
        preg_match('/<p class="popular">Explore keywords: (.*?)<\/p>/s', $html, $line);
        preg_match_all('/<a href="[^"]*">([^<]+)<\/a>/', $line[1] ?? '', $links);

        return $links[1];
    }

    public function test_the_home_page_shows_five_random_keywords_from_published_papers(): void
    {
        // "attendance" is on six papers and the rest on one each, so by count "attendance" would always be listed first.
        foreach (range(1, 6) as $i) {
            $this->paper(['title' => "Attendance Study Number {$i}"], 'Lim, Ken', 'attendance');
        }
        foreach (['agriculture', 'barangay', 'catering', 'enrollment', 'flood', 'fractions', 'housekeeping', 'library', 'reading', 'tourism', 'vendors'] as $word) {
            $this->paper(['title' => "A Study About {$word}"], 'Cruz, Ana', $word);
        }
        $this->paper(['title' => 'Unfinished Draft Study', 'published' => false, 'status' => 'draft'], 'Cruz, Ben', 'secretword');

        $picks = [];
        $seen = [];
        for ($visit = 0; $visit < 25; $visit++) {
            $html = $this->get('/')->assertOk()->getContent();
            $shown = $this->shown($html);
            $this->assertCount(5, $shown);
            $this->assertNotContains('secretword', $shown);   // never a keyword that only a draft has
            $picks[implode(',', $shown)] = true;
            $seen += array_flip($shown);
        }
        $this->assertGreaterThan(1, count($picks));            // different keywords on different visits
        $this->assertGreaterThan(5, count($seen));             // keywords on a single paper come up too
        $this->assertStringNotContainsString('Popular keywords', $html);
    }

    public function test_nothing_is_listed_without_published_keywords(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Explore keywords');
    }
}
