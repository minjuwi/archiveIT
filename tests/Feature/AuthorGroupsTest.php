<?php

namespace Tests\Feature;

use App\Models\Author;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public Authors page groups authors by paper (each thesis or capstone group together, newest first),
 * and the admin no longer has an Authors page (no rename, merge or delete of author names there).
 */
class AuthorGroupsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_authors_page_shows_each_papers_authors_together_newest_first(): void
    {
        $this->paper(['title' => 'Flood Early Warning System', 'year' => 2022], "Reyes, Ana\nGarcia, Ben", 'iot');
        $newer = $this->paper(['title' => 'Mobile Price Monitoring App', 'year' => 2025], "Santos, Rhea\nCruz, Jan Michael", 'mobile');
        $this->paper(['title' => 'Unfinished Draft Study', 'year' => 2025, 'published' => false, 'status' => 'draft'], 'Hidden, Person', 'draft');

        $html = $this->get('/browse/all/authors')->assertOk()->getContent();

        // Newest paper first; each paper's authors right under its title, in the order they were entered.
        $this->assertMatchesRegularExpression('/Mobile Price Monitoring App.*Santos, Rhea.*Cruz, Jan Michael.*Flood Early Warning System.*Reyes, Ana.*Garcia, Ben/s', $html);
        // The title opens the paper; each name still opens that author's own page.
        $this->assertStringContainsString('href="' . route('papers.show', $newer) . '"', $html);
        $this->assertStringContainsString('href="' . route('author', 'santos-rhea') . '"', $html);
        // Unpublished papers and their authors stay hidden.
        $this->assertStringNotContainsString('Unfinished Draft Study', $html);
        $this->assertStringNotContainsString('Hidden, Person', $html);
    }

    /** Three published papers (2025, 2023, 2022) and a draft, for the search and sort tests. */
    private function authorsAndPapers(): void
    {
        $this->paper(['title' => 'Mobile Price Monitoring App', 'year' => 2025], "Santos, Rhea\nCruz, Jan Michael", 'mobile');
        $this->paper(['title' => 'Library Book Tracker', 'year' => 2023], 'Santos, Maria', 'library');
        $this->paper(['title' => 'Flood Early Warning System', 'year' => 2022], "Reyes, Ana\nGarcia, Ben", 'iot');
        $this->paper(['title' => 'Unfinished Draft Study', 'year' => 2025, 'published' => false, 'status' => 'draft'], 'Santos, Hidden', 'draft');
    }

    public function test_the_authors_page_has_a_search_box_and_a_sort_bar(): void
    {
        $this->authorsAndPapers();

        $this->get('/browse/all/authors')->assertOk()
            ->assertSee('<input id="author-q" type="search" name="q"', false)
            ->assertSee('Sort by')->assertSee('A to Z');
    }

    public function test_searching_a_name_finds_that_authors_papers_with_the_words_in_any_order(): void
    {
        $this->authorsAndPapers();

        // One word: both Santos papers (never the draft), the matching names in bold.
        $html = $this->get('/browse/all/authors?q=santos')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'class="author-group"'));
        $this->assertStringContainsString('Mobile Price Monitoring App', $html);
        $this->assertStringContainsString('Library Book Tracker', $html);
        $this->assertStringNotContainsString('Flood Early Warning System', $html);
        $this->assertStringNotContainsString('Santos, Hidden', $html);
        $this->assertStringContainsString('<strong>Santos, Rhea</strong>', $html);
        $this->assertStringNotContainsString('<strong>Cruz, Jan Michael</strong>', $html);
        $this->assertStringContainsString('2 papers', $html);

        // First name and surname, in either order, find only Rhea Santos.
        foreach (['rhea santos', 'Santos, Rhea'] as $q) {
            $html = $this->get('/browse/all/authors?' . http_build_query(['q' => $q]))->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'class="author-group"'));
            $this->assertStringContainsString('Mobile Price Monitoring App', $html);
        }

        $this->get('/browse/all/authors?q=zzz')->assertOk()->assertSee('No author matches');
    }

    public function test_the_authors_page_sorts_newest_or_oldest_first_or_a_to_z_by_first_author(): void
    {
        $this->authorsAndPapers();

        // Newest first by default.
        $this->assertMatchesRegularExpression('/Mobile Price Monitoring App.*Library Book Tracker.*Flood Early Warning System/s', $this->get('/browse/all/authors')->getContent());

        // Oldest first: 2022, 2023, 2025.
        $this->assertMatchesRegularExpression('/Flood Early Warning System.*Library Book Tracker.*Mobile Price Monitoring App/s', $this->get('/browse/all/authors?sort=oldest')->getContent());
        $this->get('/browse/all/authors')->assertSee('>Oldest</a>', false);

        // A to Z by the first author's surname: Reyes, Ana / Santos, Maria / Santos, Rhea.
        $this->assertMatchesRegularExpression('/Flood Early Warning System.*Library Book Tracker.*Mobile Price Monitoring App/s', $this->get('/browse/all/authors?sort=az')->getContent());

        // Sorting keeps the search, and the sort links keep it too.
        $html = $this->get('/browse/all/authors?q=santos&sort=az')->getContent();
        $this->assertMatchesRegularExpression('/Library Book Tracker.*Mobile Price Monitoring App/s', $html);
        $this->assertStringNotContainsString('Flood Early Warning System', $html);
        $this->assertStringContainsString('href="http://localhost/browse/all/authors?q=santos"', $html);   // "Newest", search kept
    }

    public function test_the_admin_has_no_authors_page_any_more(): void
    {
        $admin = $this->user('admin');
        $this->paper([], 'Lim, Ken', 'IoT');
        $author = Author::where('name', 'Lim, Ken')->first();

        $this->actingAs($admin)->get('/admin/authors')->assertNotFound();
        $this->actingAs($admin)->put("/admin/authors/{$author->id}", ['name' => 'Someone Else'])->assertNotFound();
        $this->actingAs($admin)->post("/admin/authors/{$author->id}/merge", ['into' => 'Someone Else'])->assertNotFound();
        $this->actingAs($admin)->delete("/admin/authors/{$author->id}")->assertNotFound();
        $this->assertSame('Lim, Ken', $author->fresh()->name);

        // The admin menu no longer links to Authors.
        $html = $this->actingAs($admin)->get('/admin/papers')->assertOk()->getContent();
        $this->assertStringNotContainsString('admin/authors', $html);
    }
}
