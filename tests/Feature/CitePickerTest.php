<?php

namespace Tests\Feature;

use App\Models\Paper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Papers cited by this paper" on the admin paper form: a search box above a list of tick boxes (title, year and
 * authors), instead of a list where you held Ctrl or Cmd to pick several. The search and the chips of chosen papers
 * are added by the page's script; without it the tick boxes still work on their own.
 */
class CitePickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_form_lists_other_papers_as_tick_boxes_with_year_and_authors(): void
    {
        $admin = $this->user('admin');
        $cited = $this->paper(['title' => 'AgriPresyo: A Mobile Price Monitoring App', 'year' => 2025], "Santos, Rhea\nCruz, Jan Michael", 'agriculture');
        $other = $this->paper(['title' => 'Flood Early Warning System', 'year' => 2022], 'Reyes, Ana', 'iot');
        $paper = $this->paper(['title' => 'Vegetable Supply Tracker', 'year' => 2026], 'Lim, Ken', 'supply');
        $paper->cites()->attach($cited->id);

        $html = $this->actingAs($admin)->get("/admin/papers/{$paper->id}/edit")->assertOk()->getContent();

        // A search box above the tick boxes; the old "hold Ctrl or Cmd" list is gone.
        $this->assertStringContainsString('placeholder="Search by title, author or year"', $html);
        $this->assertStringNotContainsString('Hold Ctrl or Cmd', $html);
        $this->assertStringNotContainsString('<select id="cites"', $html);
        // Every other paper is a tick box with its year and authors (A to Z); the one already cited is ticked.
        $this->assertMatchesRegularExpression('/<input type="checkbox" name="cites\[\]" value="' . $cited->id . '" checked>/', $html);
        $this->assertMatchesRegularExpression('/<input type="checkbox" name="cites\[\]" value="' . $other->id . '"\s*>/', $html);
        $this->assertStringContainsString('2025 · Cruz, Jan Michael · Santos, Rhea', $html);
        // The paper being edited can't cite itself.
        $this->assertStringNotContainsString('name="cites[]" value="' . $paper->id . '"', $html);
    }

    public function test_ticked_papers_are_saved_and_stay_ticked_after_a_mistake(): void
    {
        $admin = $this->user('admin');
        $a = $this->paper(['title' => 'First Cited Paper', 'year' => 2023], 'Reyes, Ana', 'one');
        $b = $this->paper(['title' => 'Second Cited Paper', 'year' => 2024], 'Cruz, Ben', 'two');
        $form = ['type' => 'thesis', 'title' => 'New Paper Citing Two', 'authors' => 'Lim, Ken', 'year' => 2025, 'cites' => [(string) $a->id, (string) $b->id]];

        // The title was left empty: the form comes back with the error and both papers still ticked.
        $html = $this->actingAs($admin)->from('/admin/papers/new')->followingRedirects()
            ->post('/admin/papers', ['title' => ''] + $form)->assertOk()->getContent();
        foreach ([$a, $b] as $p) {
            $this->assertMatchesRegularExpression('/name="cites\[\]" value="' . $p->id . '" checked>/', $html);
        }

        $this->actingAs($admin)->post('/admin/papers', $form)->assertRedirect('/admin/papers');
        $saved = Paper::where('title', 'New Paper Citing Two')->firstOrFail();
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $saved->cites->pluck('id')->all());
    }
}
