<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Paper lists in two columns (browse, search, home, author pages); My library and Check a title stay one column. */
class PaperGridTest extends TestCase
{
    use RefreshDatabase;

    private function dom(string $html): DOMXPath
    {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        return new DOMXPath($doc);
    }

    /** [papers inside a two-column grid, papers anywhere on the page] */
    private function cards(string $url): array
    {
        $x = $this->dom($this->get($url)->assertOk()->getContent());

        return [
            $x->query('//div[contains(@class, "paper-grid")]/article[@class="paper"]')->length,
            $x->query('//article[@class="paper"]')->length,
        ];
    }

    public function test_browse_search_home_and_author_pages_list_every_paper_in_the_grid(): void
    {
        $papers = [];
        foreach (['Mobile Attendance Monitoring System', 'Mobile Library Locator', 'Mobile Clinic Queue'] as $title) {
            $papers[] = $this->paper(['title' => $title, 'title_key' => \App\Models\Paper::titleKey($title)], "Dela Cruz, Juan", 'mobile');
        }
        $author = $papers[0]->authors->first();

        foreach (['/browse/all/papers', '/search?q=mobile', '/browse/type/capstone', '/browse/keyword/mobile', '/', "/authors/{$author->slug}"] as $url) {
            $this->assertSame([3, 3], $this->cards($url), $url);
        }
    }

    public function test_a_page_holds_16_papers_so_the_last_row_is_full(): void
    {
        foreach (range(1, 17) as $i) {
            $this->paper(['title' => "Paper Number {$i}", 'title_key' => "papernumber{$i}"], 'Cruz, Ana', '');
        }

        $this->assertSame([16, 16], $this->cards('/browse/all/papers'));
        $this->assertSame([1, 1], $this->cards('/browse/all/papers?page=2'));
    }

    public function test_my_library_and_check_a_title_stay_one_column(): void
    {
        $paper = $this->paper(['title' => 'Mobile Attendance Monitoring System']);
        $student = $this->user('student');
        $this->actingAs($student)->post("/library/{$paper->id}");

        $this->assertSame([0, 1], $this->cards('/library'));
        $this->assertSame([0, 1], $this->cards('/check-title?title=' . urlencode('Mobile Attendance Monitoring System')));
    }
}
