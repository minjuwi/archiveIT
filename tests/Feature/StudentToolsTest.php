<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_bibliography_from_the_library(): void
    {
        $u = $this->user();
        $b = $this->paper(['title' => 'Zebra Crossing Safety Study', 'year' => 2023], 'Santos, Maria', 'safety');
        $a = $this->paper(['title' => 'Online Enrollment System', 'year' => 2024], 'Abad, Carlo', 'web');
        $u->library()->attach([$b->id, $a->id]);

        $page = $this->actingAs($u)->get('/library/bibliography')->assertOk()->assertSee('References');
        $html = $page->getContent();
        $this->assertLessThan(strpos($html, 'Santos, M.'), strpos($html, 'Abad, C.')); // alphabetical by author
        $this->assertStringContainsString('<em>Online Enrollment System</em>', $html);

        $this->actingAs($u)->get('/library/bibliography?style=mla')->assertSee('Works Cited')->assertSee('Abad, Carlo.');
        $this->actingAs($u)->get('/library/bibliography?style=ieee')->assertSee('[1] C. Abad', false)->assertSee('[2] M. Santos', false);

        $doc = $this->actingAs($u)->get('/library/bibliography?download=doc')->assertOk()->assertHeader('Content-Type', 'application/msword');
        $this->assertStringContainsString('text-indent:-0.5in', $doc->getContent());
        $txt = $this->actingAs($u)->get('/library/bibliography?download=txt')->assertOk();
        $this->assertStringStartsWith("References\r\n\r\nAbad, C. (2024). Online Enrollment System", $txt->getContent());
    }

    public function test_bibliography_for_one_folder_only(): void
    {
        $u = $this->user();
        $folder = $u->folders()->create(['name' => 'Chapter 2']);
        $in = $this->paper(['title' => 'Inside The Folder']);
        $out = $this->paper(['title' => 'Outside The Folder']);
        $u->library()->attach($in->id, ['folder_id' => $folder->id]);
        $u->library()->attach($out->id);

        $this->actingAs($u)->get("/library/bibliography?folder={$folder->id}")->assertSee('Inside The Folder')->assertDontSee('Outside The Folder')->assertSee('Chapter 2');
        $this->actingAs($this->user())->get("/library/bibliography?folder={$folder->id}")->assertNotFound(); // someone else's folder
    }

    public function test_recently_viewed_papers(): void
    {
        $u = $this->user();
        $p = $this->paper(['title' => 'A Paper I Opened']);
        $this->actingAs($u)->get('/library')->assertSee('Papers you open appear here');
        $this->actingAs($u)->get("/papers/{$p->id}")->assertOk();
        $this->actingAs($u)->get('/library')->assertSee('A Paper I Opened');

        $this->actingAs($u)->delete('/library/recent')->assertRedirect();
        $this->actingAs($u)->get('/library')->assertDontSee('A Paper I Opened');
        $this->app['auth']->forgetGuards();
        $this->get("/papers/{$p->id}")->assertOk(); // guests are not tracked
        $this->assertSame(0, \DB::table('recent_views')->count());
    }

    public function test_in_app_alerts_for_saved_searches(): void
    {
        $u = $this->user();
        $this->actingAs($u)->post('/saved-searches', ['params' => ['q' => 'flood']])->assertRedirect();
        $search = $u->savedSearches()->firstOrFail();
        $this->travel(1)->minutes();
        $this->paper(['title' => 'Flood Warning App', 'published_at' => now()]);
        $this->paper(['title' => 'Unrelated Canteen Study', 'abstract' => 'About food.', 'published_at' => now()]);
        \Cache::flush();

        $this->assertSame(1, $search->fresh()->newCount());
        $this->actingAs($u)->get('/')->assertSee('class="nav-badge"', false);      // badge on "My library" on every page
        $this->actingAs($u)->get('/library')->assertSee('1 new paper')->assertSee('1 new');

        $this->actingAs($u)->get("/saved-searches/{$search->id}/open")->assertRedirect(route('search', ['q' => 'flood']));
        $this->assertSame(0, $search->fresh()->newCount());
        $this->actingAs($u)->get('/')->assertDontSee('class="nav-badge"', false);
        $this->actingAs($this->user())->get("/saved-searches/{$search->id}/open")->assertNotFound();
    }
}
