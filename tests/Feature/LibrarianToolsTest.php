<?php

namespace Tests\Feature;

use App\Models\Paper;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibrarianToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_needs_attention_lists_incomplete_papers(): void
    {
        $program = Program::create(['name' => 'BS Information Technology', 'slug' => 'bsit']);
        $complete = $this->paper(['title' => 'Complete Paper Title', 'pdf_path' => 'papers/x.pdf', 'program_id' => $program->id, 'adviser' => 'Prof. Reyes']);
        $incomplete = $this->paper(['title' => 'Incomplete Paper Title', 'abstract' => null], 'Lim, Ken', '');
        $lib = $this->user('librarian');

        $this->actingAs($lib)->get('/admin/dashboard')->assertOk()
            ->assertSee('Needs attention')->assertSee('Incomplete Paper Title')->assertDontSee('Complete Paper Title');
        $this->actingAs($lib)->get('/admin/papers?attention=1')->assertOk()
            ->assertSee('Incomplete Paper Title')->assertDontSee('Complete Paper Title')
            ->assertSee('Missing: PDF, abstract, program, adviser');   // keywords are picked automatically, so never "missing"
        $this->assertSame([], $complete->fresh()->missingItems());
    }

    public function test_a_likely_duplicate_needs_confirming(): void
    {
        $this->paper(['title' => 'Flood Alert System', 'year' => 2024]);
        $lib = $this->user('librarian');
        $form = ['type' => 'thesis', 'title' => 'Flood  alert system', 'authors' => 'Lim, Ken', 'year' => 2024];

        $this->actingAs($lib)->from('/admin/papers/new')->post('/admin/papers', $form)->assertRedirect('/admin/papers/new');
        $this->assertSame('Flood Alert System', session('duplicate')['title']);
        $this->assertSame(1, Paper::count());
        $this->actingAs($lib)->get('/admin/papers/new')->assertSee('This looks like a duplicate');

        $this->actingAs($lib)->post('/admin/papers', $form + ['confirm_duplicate' => '1'])->assertRedirect('/admin/papers');
        $this->assertSame(2, Paper::count());
        $this->actingAs($lib)->post('/admin/papers', ['title' => 'Flood Alert System', 'year' => 2023] + $form)->assertRedirect('/admin/papers'); // another year: fine
    }

    public function test_the_paper_form_has_no_call_number_or_printed_copy(): void
    {
        $lib = $this->user('librarian');

        // Neither the "Shelf / call number" box nor the "Printed copy" choice is on the paper form.
        $form = $this->actingAs($lib)->get('/admin/papers/new')->assertOk()->getContent();
        foreach (['name="call_number"', 'name="copy_status"', 'call number', 'Printed copy', 'No printed copy recorded'] as $gone) {
            $this->assertStringNotContainsString($gone, $form);
        }

        // Values sent anyway are ignored.
        $this->actingAs($lib)->post('/admin/papers', [
            'type' => 'thesis', 'title' => 'Shelved Thesis', 'authors' => 'Lim, Ken', 'year' => 2022, 'published' => '1',
            'call_number' => 'TH 2022 BSIT-012', 'copy_status' => 'borrowed',
        ])->assertRedirect('/admin/papers');
        $p = Paper::where('title', 'Shelved Thesis')->firstOrFail();
        $this->assertSame([null, null], [$p->call_number, $p->copy_status]);

        // Values saved before the boxes were removed stay in the database but aren't shown on the paper's page.
        $p->forceFill(['call_number' => 'TH 2022 BSIT-012', 'copy_status' => 'borrowed'])->save();
        $this->get("/papers/{$p->id}")->assertOk()->assertDontSee('Printed copy')->assertDontSee('Borrowed')->assertDontSee('TH 2022 BSIT-012');
    }

    public function test_collection_report_downloads_as_a_spreadsheet(): void
    {
        $this->paper()->forceFill(['call_number' => 'CP 2024-001', 'copy_status' => 'available'])->save(); // values from before
        $res = $this->actingAs($this->user('librarian'))->get('/admin/papers/report.csv')->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv); // Excel reads it as UTF-8
        $this->assertStringContainsString('ID,Title,Type,Year,Program,Authors', $csv);
        $this->assertStringContainsString('"Mobile Attendance Monitoring System","Capstone project",2024', $csv);
        $this->assertStringContainsString('"Dela Cruz, Juan; Santos, Maria"', $csv);
        // No "Call number" or "Printed copy" columns any more: "Embargo until" is followed by "Views".
        $this->assertStringContainsString('"Embargo until",Views,Downloads,"Added on"', $csv);
        foreach (['Call number', 'Printed copy', 'CP 2024-001', 'Available on the shelf'] as $gone) {
            $this->assertStringNotContainsString($gone, $csv);
        }
        $this->actingAs($this->user('student'))->get('/admin/papers/report.csv')->assertForbidden();
    }
}
