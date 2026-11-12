<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The home page's "Latest papers": the 6 newest papers, then a "Browse all papers" button under them. */
class HomeLatestPapersTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_lists_the_six_latest_papers_then_the_browse_all_button(): void
    {
        foreach (range(1, 8) as $i) {
            $this->paper(['title' => "Latest Paper Number {$i}", 'year' => 2018 + $i]); // number 8 is the newest (2026)
        }

        $html = $this->get('/')->assertOk()->getContent();
        $start = strpos($html, '<h2>Latest papers</h2>');
        $section = substr($html, $start, strpos($html, '</section>', $start) - $start);

        // The 6 newest, newest first; the 2 oldest only on Browse papers.
        $this->assertSame(6, substr_count($section, '<article class="paper">'));
        $this->assertMatchesRegularExpression('/Number 8.*Number 7.*Number 6.*Number 5.*Number 4.*Number 3/s', $section);
        $this->assertStringNotContainsString('Number 2', $section);
        $this->assertStringNotContainsString('Number 1<', $section);

        // "Browse all papers" comes after the papers, not beside the heading.
        $button = '<p class="section-more"><a class="btn btn-ghost" href="' . route('browse.all') . '">Browse all papers</a></p>';
        $this->assertStringContainsString($button, $section);
        $this->assertGreaterThan(strrpos($section, '<article class="paper">'), strpos($section, $button));
        $this->assertStringNotContainsString('Browse all papers', substr($section, 0, strpos($section, 'paper-grid')));
    }

    public function test_no_button_when_there_are_no_papers_yet(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('class="section-more"', $html);
    }
}
