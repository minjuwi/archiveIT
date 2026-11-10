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

        // Keywords keep their page, and the admin menu no longer links to Authors.
        $html = $this->actingAs($admin)->get('/admin/keywords')->assertOk()->getContent();
        $this->assertStringNotContainsString('admin/authors', $html);
    }
}
