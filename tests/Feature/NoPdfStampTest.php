<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The "Stamp the reader's name on PDFs" setting was removed: PDFs are always sent exactly as stored. */
class NoPdfStampTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdfs_are_sent_exactly_as_stored_even_if_the_old_setting_was_saved_on(): void
    {
        Storage::fake(config('archiveit.pdf_disk'));
        $f = new \FPDF();
        $f->AddPage();
        $f->SetFont('Helvetica', '', 12);
        $f->Cell(60, 10, 'Sample thesis page');
        $stored = $f->Output('S');
        Storage::disk(config('archiveit.pdf_disk'))->put('papers/sample.pdf', $stored);
        $paper = $this->paper(['pdf_path' => 'papers/sample.pdf']);
        // What the removed switch used to turn on, and a choice saved on Admin > Settings before it was removed.
        config(['archiveit.watermark' => true]);
        DB::table('settings')->insert(['key' => 'watermark', 'value' => '1', 'created_at' => now(), 'updated_at' => now()]);

        $sent = $this->actingAs($this->user('student', ['name' => 'Ana Santos']))->get("/papers/{$paper->id}/pdf")->assertOk()->streamedContent();

        $this->assertSame($stored, $sent);
    }

    public function test_settings_has_no_stamp_switch(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/settings')->assertOk()
            ->assertDontSee('Stamp the reader')
            ->assertSee('Full PDFs need an account');
    }
}
