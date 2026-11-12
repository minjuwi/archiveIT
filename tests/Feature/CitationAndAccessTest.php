<?php

namespace Tests\Feature;

use App\Models\Paper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CitationAndAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_citation_formats(): void
    {
        $p = $this->paper();
        $this->assertStringStartsWith('Dela Cruz, J., & Santos, M. (2024). Mobile Attendance Monitoring System [Capstone project', $p->apa());
        $this->assertStringStartsWith('Dela Cruz, Juan, and Maria Santos. Mobile Attendance Monitoring System. 2024.', $p->mla());
        $this->assertStringStartsWith('J. Dela Cruz and M. Santos, “Mobile Attendance Monitoring System,” Capstone project', $p->ieee());
        $bib = $p->bibtex();
        $this->assertStringContainsString('@mastersthesis{delacruz2024mobile,', $bib);
        $this->assertStringContainsString('author = {Dela Cruz, Juan and Santos, Maria}', $bib);
        $this->assertStringContainsString('title = {{Mobile Attendance Monitoring System}}', $bib);
        $ris = $p->ris();
        $this->assertStringStartsWith("TY  - THES\r\nAU  - Dela Cruz, Juan\r\nAU  - Santos, Maria\r\n", $ris);
        $this->assertStringEndsWith("ER  -\r\n", $ris);
    }

    public function test_three_authors_use_et_al_in_mla(): void
    {
        $p = $this->paper([], "Dela Cruz, Juan\nSantos, Maria\nReyes, Ana");
        $this->assertStringStartsWith('Dela Cruz, Juan, et al. ', $p->mla());
    }

    /** A paper's Cite box keeps its BibTeX and RIS downloads; the Export links on search results and My library are gone. */
    public function test_a_papers_citation_downloads_stay_but_search_and_library_exports_are_gone(): void
    {
        $p = $this->paper();
        $this->get("/papers/{$p->id}")->assertOk()->assertSee('Download BibTeX')->assertSee('Download RIS');
        $this->get("/papers/{$p->id}/cite.bib")->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="delacruz2024mobile.bib"');
        $this->get("/papers/{$p->id}/cite.ris")->assertOk()->assertSee('TY  - THES', false);

        $student = $this->user();
        $this->get('/search/export.bib?q=a')->assertNotFound();
        $this->get('/search/export.ris?q=a')->assertNotFound();
        $this->actingAs($student)->get('/library/export.ris')->assertNotFound();
        $this->actingAs($student)->get('/search?q=mobile')->assertOk()->assertDontSee('/search/export.');
        $this->actingAs($student)->post("/library/{$p->id}");
        $this->actingAs($student)->get('/library')->assertOk()->assertDontSee('/library/export.')->assertDontSee('<h2>Export</h2>', false);
    }

    public function test_pdf_access_rules(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('papers/a.pdf', '%PDF-1.4 test');
        config(['archiveit.pdf_requires_login' => true]);
        $p = $this->paper(['pdf_path' => 'papers/a.pdf']);
        $reader = $this->user('student');

        $this->get("/papers/{$p->id}/pdf")->assertRedirect('/login');
        // Viewing the PDF in the viewer is not a download...
        $this->actingAs($reader)->get("/papers/{$p->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(0, $p->fresh()->downloads);
        // ...the viewer's Download button is.
        $this->actingAs($reader)->get("/papers/{$p->id}/pdf?download=1")->assertOk()->assertDownload();
        $this->assertSame(1, $p->fresh()->downloads);
        $this->assertSame(1, (int) DB::table('paper_stats')->where('paper_id', $p->id)->sum('downloads'));

        $p->update(['access' => 'public']);
        auth()->logout();
        $this->get("/papers/{$p->id}/pdf")->assertOk();

        $p->update(['embargo_until' => now()->addMonth()->toDateString()]);
        $this->actingAs($reader)->get("/papers/{$p->id}/pdf")->assertForbidden();
        $this->actingAs($reader)->get("/papers/{$p->id}")->assertSee('PDF available');
        $this->actingAs($this->user('admin'))->get("/papers/{$p->id}/pdf")->assertOk();

        $p->update(['embargo_until' => null, 'access' => 'private']);
        $this->actingAs($reader)->get("/papers/{$p->id}/pdf")->assertForbidden();
    }

    public function test_views_are_counted_once_per_session_and_feed_trending(): void
    {
        $p = $this->paper();
        $this->get("/papers/{$p->id}")->assertOk();
        $this->get("/papers/{$p->id}")->assertOk();
        $this->assertSame(1, $p->fresh()->views);
        $this->assertSame(1, (int) DB::table('paper_stats')->where('paper_id', $p->id)->value('views'));
        $this->get('/')->assertOk()->assertSee('Trending this month');
    }

    public function test_drafts_are_hidden(): void
    {
        $p = $this->paper(['published' => false, 'status' => 'draft']);
        $this->get("/papers/{$p->id}")->assertNotFound();
        $this->get("/papers/{$p->id}/cite.bib")->assertNotFound();
        $this->actingAs($this->user('admin'))->get("/papers/{$p->id}")->assertOk();
        $this->assertSame(0, Paper::published()->count());
    }
}
