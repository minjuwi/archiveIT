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

    public function test_shelf_location_is_saved_and_shown(): void
    {
        $lib = $this->user('librarian');
        $this->actingAs($lib)->post('/admin/papers', [
            'type' => 'thesis', 'title' => 'Shelved Thesis', 'authors' => 'Lim, Ken', 'year' => 2022, 'published' => '1',
            'call_number' => 'TH 2022 BSIT-012', 'copy_status' => 'borrowed',
        ])->assertRedirect('/admin/papers');
        $p = Paper::where('title', 'Shelved Thesis')->firstOrFail();
        $this->assertSame(['TH 2022 BSIT-012', 'borrowed'], [$p->call_number, $p->copy_status]);
        $this->get("/papers/{$p->id}")->assertSee('Printed copy')->assertSee('Borrowed')->assertSee('Shelf TH 2022 BSIT-012');
        $this->actingAs($lib)->post('/admin/papers', ['type' => 'thesis', 'title' => 'Bad Status', 'authors' => 'Lim, Ken', 'year' => 2022, 'copy_status' => 'lost'])
            ->assertSessionHasErrors('copy_status');
    }

    public function test_collection_report_downloads_as_a_spreadsheet(): void
    {
        $this->paper(['call_number' => 'CP 2024-001', 'copy_status' => 'available']);
        $res = $this->actingAs($this->user('librarian'))->get('/admin/papers/report.csv')->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv); // Excel reads it as UTF-8
        $this->assertStringContainsString('ID,Title,Type,Year,Program,Authors', $csv);
        $this->assertStringContainsString('"Mobile Attendance Monitoring System","Capstone project",2024', $csv);
        $this->assertStringContainsString('"Dela Cruz, Juan; Santos, Maria"', $csv);
        $this->assertStringContainsString('"CP 2024-001","Available on the shelf"', $csv);
        $this->actingAs($this->user('student'))->get('/admin/papers/report.csv')->assertForbidden();
    }
}
