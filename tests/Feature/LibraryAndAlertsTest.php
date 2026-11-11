<?php

namespace Tests\Feature;

use App\Models\SavedSearch;
use App\Notifications\SearchAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LibraryAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_folders_and_notes(): void
    {
        $u = $this->user();
        $p = $this->paper();
        $this->actingAs($u)->post("/library/{$p->id}")->assertRedirect();
        $this->actingAs($u)->post('/library/folders', ['name' => 'Chapter 2 sources'])->assertRedirect();
        $folder = $u->folders()->firstOrFail();

        $this->actingAs($u)->patch("/library/{$p->id}", ['folder_id' => $folder->id, 'note' => 'Good for RRL'])->assertRedirect();
        $this->actingAs($u)->get("/library?folder={$folder->id}")->assertOk()->assertSee('Good for RRL')->assertSee($p->title);
        $this->actingAs($u)->get('/library/export.ris?folder=' . $folder->id)->assertOk()->assertSee('TY  - THES', false);

        // Someone else's folder cannot be used or opened.
        $other = $this->user();
        $this->actingAs($other)->get("/library?folder={$folder->id}")->assertNotFound();
        $this->actingAs($other)->delete("/library/folders/{$folder->id}")->assertNotFound();

        $this->actingAs($u)->delete("/library/folders/{$folder->id}")->assertRedirect('/library');
        $this->assertSame([$p->id], $u->fresh()->savedIds()); // paper stays saved
    }

    /** The live site cannot send email, so saving a search promises no email: new matches show up on My library. */
    public function test_saved_searches_show_new_papers_on_my_library_and_send_no_email(): void
    {
        Notification::fake();
        $u = $this->user();
        $this->actingAs($u)->post('/saved-searches', ['params' => ['q' => 'attendance', 'type' => 'capstone']])->assertRedirect();
        $this->actingAs($u)->post('/saved-searches', ['params' => ['type' => 'capstone', 'q' => 'attendance']]); // same search, other order
        $this->assertSame(1, $u->savedSearches()->count());
        $search = $u->savedSearches()->first();
        $this->assertSame('attendance · Capstones', $search->name);
        $this->assertFalse($search->alerts);

        $this->paper(['published_at' => now()->addMinute()]);   // matches
        $this->paper(['title' => 'Inventory System', 'abstract' => 'Tracks stock levels.', 'published_at' => now()->addMinute()], 'Lim, Ken', 'inventory');
        $this->travel(2)->minutes(); // the papers above were published after the search was saved

        // My library counts the new match, with no email switch; the daily job emails nobody.
        $this->actingAs($u)->get('/library')->assertOk()->assertSee('1 new')->assertDontSee('Alerts on')->assertDontSee('Alerts off');
        $this->artisan('archiveit:search-alerts')->assertSuccessful();
        Notification::assertNothingSent();

        // Opening the search clears its badge. The old alerts switch is gone.
        $this->actingAs($u)->get("/saved-searches/{$search->id}/open")->assertRedirect();
        $this->actingAs($u)->get('/library')->assertOk()->assertDontSee('1 new');
        $this->actingAs($u)->patch("/saved-searches/{$search->id}")->assertMethodNotAllowed();
        $this->actingAs($this->user())->delete("/saved-searches/{$search->id}")->assertNotFound();
    }

    public function test_the_search_page_offers_to_save_a_search_without_promising_email(): void
    {
        $this->paper();
        $this->get('/search?q=attendance')->assertOk()->assertSee('Sign in to save this search')->assertDontSee('get alerts');
        $this->actingAs($this->user())->get('/search?q=attendance')->assertOk()->assertSee('>Save search</button>', false)->assertDontSee('email me');
    }

    public function test_existing_saved_searches_stop_asking_for_email(): void
    {
        $search = $this->user()->savedSearches()->create(['name' => 'attendance', 'params' => ['q' => 'attendance'], 'alerts' => true]);

        (require database_path('migrations/2026_11_11_000001_turn_off_search_email_alerts.php'))->up();

        $this->assertFalse($search->fresh()->alerts);
    }

    public function test_describe_saved_search(): void
    {
        $this->assertSame('All papers', SavedSearch::describe([]));
        $this->assertSame('by Reyes · Theses · 2020–2024', SavedSearch::describe(['author' => 'Reyes', 'type' => 'thesis', 'from' => 2020, 'to' => 2024]));
    }
}
