<?php

namespace Tests\Feature;

use App\Models\Paper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Author names show A to Z (by surname, as names are written "Surname, First Name") wherever papers are listed or
 * shown. Citations and the Edit paper form keep the order typed on the paper: the first author matters there.
 */
class AuthorsAtoZTest extends TestCase
{
    use RefreshDatabase;

    private const SHOWN = 'Abad, Leo, Cruz, Jan Michael, Santos, Rhea';

    private function typedSantosCruzAbad(): Paper
    {
        return $this->paper(['title' => 'Mobile Price Monitoring App', 'year' => 2025], "Santos, Rhea\nCruz, Jan Michael\nAbad, Leo", 'mobile');
    }

    public function test_the_landing_page_and_paper_lists_show_authors_a_to_z(): void
    {
        $this->typedSantosCruzAbad();

        $this->get('/')->assertOk()->assertSee(self::SHOWN);
        $this->get('/search?q=mobile')->assertOk()->assertSee(self::SHOWN);
    }

    public function test_the_paper_page_lists_authors_a_to_z_but_its_citations_keep_the_typed_order(): void
    {
        $paper = $this->typedSantosCruzAbad();

        $html = $this->get("/papers/{$paper->id}")->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/class="paper-authors">[^\n]*Abad, Leo[^\n]*Cruz, Jan Michael[^\n]*Santos, Rhea/', $html);
        $this->assertStringContainsString('Santos, R., Cruz, J. M., &amp; Abad, L.', $html); // APA in the Cite box
    }

    public function test_admin_papers_list_shows_authors_a_to_z_and_the_edit_form_keeps_the_typed_order(): void
    {
        $paper = $this->typedSantosCruzAbad();
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/admin/papers')->assertOk()->assertSee(self::SHOWN);
        $this->actingAs($admin)->get("/admin/papers/{$paper->id}/edit")->assertOk()->assertSee("Santos, Rhea\nCruz, Jan Michael\nAbad, Leo");
    }

    public function test_the_authors_page_shows_names_a_to_z_and_its_a_to_z_sort_uses_the_first_name_shown(): void
    {
        $this->typedSantosCruzAbad();                                                                                     // first shown: Abad
        $this->paper(['title' => 'Flood Early Warning System', 'year' => 2022], "Reyes, Ana\nBautista, Ben", 'iot');   // first shown: Bautista
        $this->paper(['title' => 'Library Book Tracker', 'year' => 2023], 'Aquino, Maria', 'library');                 // Aquino

        $this->assertMatchesRegularExpression('/Abad, Leo.*Cruz, Jan Michael.*Santos, Rhea/s', $this->get('/browse/all/authors')->getContent());

        // Abad, then Aquino, then Bautista (typed first authors would give Aquino, Reyes, Santos).
        $this->assertMatchesRegularExpression('/Mobile Price Monitoring App.*Library Book Tracker.*Flood Early Warning System/s', $this->get('/browse/all/authors?sort=az')->getContent());
    }
}
