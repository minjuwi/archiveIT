<?php

namespace Tests\Feature;

use App\Models\Keyword;
use App\Models\Paper;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Staff no longer type keywords: ArchiveIT picks them from each paper's title and abstract whenever the paper is
 * saved, existing papers got them once, and the admin has no Keywords page. (How words are scored: KeywordPickerTest.)
 */
class AutomaticKeywordsTest extends TestCase
{
    use RefreshDatabase;

    private const RICE = ['type' => 'capstone', 'title' => 'Rice Price Monitoring App', 'authors' => 'Lim, Ken', 'year' => 2025,
        'abstract' => 'Farmers check rice prices daily. The app sends price alerts to farmers on Android.'];

    private const FLOOD = ['type' => 'capstone', 'title' => 'Flood Alert System', 'authors' => 'Lim, Ken', 'year' => 2025,
        'abstract' => 'Sensors warn residents about rising rivers.'];

    public function test_saving_a_paper_picks_its_keywords_from_the_title_and_abstract(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/papers/new')->assertOk()->assertDontSee('name="keywords"', false);

        $this->actingAs($admin)->post('/admin/papers', self::RICE + ['keywords' => 'typed, words'])->assertRedirect();

        // The only paper, so every word is equally rare: price 5, rice 4, monitoring 3, farmers 2, then Android wins a tie.
        $paper = Paper::firstWhere('title', 'Rice Price Monitoring App');
        $this->assertSame(['price', 'rice', 'monitoring', 'farmers', 'Android'], $paper->keywords->pluck('name')->all());
        $this->assertFalse(Keyword::where('name', 'typed')->exists());   // anything typed is ignored
    }

    public function test_editing_a_paper_picks_new_keywords_and_drops_ones_no_paper_uses(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/papers', self::RICE)->assertRedirect();
        $paper = Paper::firstWhere('title', 'Rice Price Monitoring App');

        $this->actingAs($admin)->put("/admin/papers/{$paper->id}", self::FLOOD)->assertRedirect();

        // flood 3 and alert 3 (flood comes first), then a tie the longer words win: residents, then sensors before rising.
        $this->assertSame(['flood', 'alert', 'residents', 'sensors', 'rising'], $paper->fresh()->keywords->pluck('name')->all());
        $this->assertSame(5, Keyword::count());   // price, rice... were used by no other paper, so they are gone
    }

    public function test_existing_papers_get_automatic_keywords_once_and_typed_ones_no_paper_uses_are_removed(): void
    {
        // "PRICE" was typed: the automatic "price" must not take over the typed spelling.
        $rice = $this->paper(['title' => self::RICE['title'], 'abstract' => self::RICE['abstract']], 'Lim, Ken', 'PRICE, attendance');
        $flood = $this->paper(['title' => self::FLOOD['title'], 'abstract' => self::FLOOD['abstract']], 'Lim, Ken', 'iot, sensors');

        (require database_path('migrations/2026_11_10_000002_pick_keywords_automatically.php'))->up();

        // 2 papers: "alert" is in both, so it counts less for the rice paper (1 x 1.0 = 1.0 against 1.41 for the others).
        $this->assertSame(['price', 'rice', 'monitoring', 'farmers', 'Android'], $rice->fresh()->keywords->pluck('name')->all());
        $this->assertSame(['flood', 'alert', 'residents', 'sensors', 'rising'], $flood->fresh()->keywords->pluck('name')->all());
        $this->assertSame(10, Keyword::count());   // "PRICE", "attendance", "iot" and the typed "sensors" are gone
    }

    public function test_existing_papers_get_two_word_keywords_once(): void
    {
        $paper = $this->paper(['title' => 'Front Desk Booking App', 'abstract' => 'Small inns use a front desk screen for bookings.'], 'Lim, Ken', 'front, desk');

        (require database_path('migrations/2026_11_11_000002_pick_two_word_keywords.php'))->up();

        // "front desk" appears twice, so it is one keyword and its words are not used alone (see KeywordPickerTest).
        $this->assertSame(['front desk', 'bookings', 'screen', 'inns'], $paper->fresh()->keywords->pluck('name')->all());
        $this->assertSame(4, Keyword::count());   // the single "front" and "desk" are gone
    }

    public function test_related_articles_share_words_not_keywords_closest_first(): void
    {
        // Each paper has its own keyword, so none shares one with the rice paper.
        $rice = $this->paper(['title' => 'Rice Price Monitoring', 'abstract' => 'Farmers watch rice prices.'], 'Lim, Ken', 'alpha');
        $this->paper(['title' => 'Rice Price Alerts', 'abstract' => 'Farmers get rice price alerts.'], 'Cruz, Ana', 'beta');
        $this->paper(['title' => 'Corn Price Tracker', 'abstract' => 'Shops track corn prices.'], 'Reyes, Ben', 'gamma');
        $this->paper(['title' => 'Library Book Tracker', 'abstract' => 'Students borrow books.'], 'Garcia, Lea', 'delta');
        $this->paper(['title' => 'Rice Price Alerts Draft', 'abstract' => 'Farmers get rice price alerts.', 'published' => false, 'status' => 'draft'], 'Santos, Mia', 'epsilon');

        $html = $this->get("/papers/{$rice->id}/related")->assertOk()->getContent();

        // Worked out by hand over these 5 papers: alerts 55, corn 20, library 0. Drafts and the paper itself are never listed.
        $this->assertMatchesRegularExpression('/Rice Price Alerts<.*Corn Price Tracker/s', $html);
        $this->assertStringNotContainsString('Library Book Tracker', $html);
        $this->assertStringNotContainsString('Rice Price Alerts Draft', $html);
        $this->assertSame(2, substr_count($html, 'class="paper"'));
    }

    public function test_the_admin_has_no_keywords_page_any_more(): void
    {
        $admin = $this->user('admin');
        $this->paper();
        $keyword = Keyword::first();

        $this->actingAs($admin)->get('/admin/keywords')->assertNotFound();
        $this->actingAs($admin)->put("/admin/keywords/{$keyword->id}", ['name' => 'Renamed'])->assertNotFound();
        $this->actingAs($admin)->post("/admin/keywords/{$keyword->id}/merge", ['into' => 'attendance'])->assertNotFound();
        $this->actingAs($admin)->delete("/admin/keywords/{$keyword->id}")->assertNotFound();
        $this->assertSame($keyword->name, $keyword->fresh()->name);

        $html = $this->actingAs($admin)->get('/admin/papers')->assertOk()->getContent();
        $this->assertStringNotContainsString('admin/keywords', $html);   // no menu link
    }

    public function test_needs_attention_no_longer_asks_for_keywords(): void
    {
        $program = Program::create(['name' => 'Bachelor of Science in Information Technology', 'slug' => 'bsit']);
        $paper = $this->paper(['pdf_path' => 'papers/x.pdf', 'adviser' => 'Prof. Ramon Villanueva', 'program_id' => $program->id], 'Lim, Ken', '');

        $this->assertSame([], $paper->missingItems());
        $this->assertSame(0, Paper::needsAttention()->count());
        $this->actingAs($this->user('admin'))->get('/admin/papers?attention=1')->assertOk()->assertSee('missing a PDF, abstract, program or adviser');
    }
}
