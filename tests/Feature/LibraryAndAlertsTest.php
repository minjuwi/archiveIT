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

    public function test_saved_search_alerts(): void
    {
        Notification::fake();
        $u = $this->user();
        $this->actingAs($u)->post('/saved-searches', ['params' => ['q' => 'attendance', 'type' => 'capstone']])->assertRedirect();
        $this->actingAs($u)->post('/saved-searches', ['params' => ['type' => 'capstone', 'q' => 'attendance']]); // same search, other order
        $this->assertSame(1, $u->savedSearches()->count());
        $search = $u->savedSearches()->first();
        $this->assertSame('attendance · Capstones', $search->name);

        $this->paper(['published_at' => now()->addMinute()]);
        $this->paper(['title' => 'Inventory System', 'abstract' => 'Tracks stock levels.', 'published_at' => now()->addMinute()], 'Lim, Ken', 'inventory');
        $this->travel(2)->minutes(); // the papers above were published after the search was saved
        $this->artisan('archiveit:search-alerts')->assertSuccessful();
        Notification::assertSentTo($u, SearchAlert::class, fn ($n) => $n->papers->count() === 1);

        // Nothing new: no second email.
        Notification::fake();
        $this->artisan('archiveit:search-alerts');
        Notification::assertNothingSent();

        $this->actingAs($u)->patch("/saved-searches/{$search->id}")->assertRedirect();
        $this->assertFalse($search->fresh()->alerts);
        $this->actingAs($this->user())->delete("/saved-searches/{$search->id}")->assertNotFound();
    }

    public function test_describe_saved_search(): void
    {
        $this->assertSame('All papers', SavedSearch::describe([]));
        $this->assertSame('by Reyes · Theses · 2020–2024', SavedSearch::describe(['author' => 'Reyes', 'type' => 'thesis', 'from' => 2020, 'to' => 2024]));
    }
}
