<?php

namespace Tests\Feature;

use App\Console\Commands\SamplePapers;
use App\Models\Author;
use App\Models\Keyword;
use App\Models\Paper;
use App\Services\RelatedPapers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Papers are uploaded from their PDF through Admin > Papers > Add paper: the abstract, keywords, citations (read from the
 * References page) and related articles come from the manuscript. The sample PDFs for demos are kept outside the
 * project and uploaded the same way; archiveit:sample-papers --remove deletes the papers made from them, since every
 * page of a sample PDF carries SamplePapers::MARKER. These tests make their own small manuscripts.
 */
class SamplePapersTest extends TestCase
{
    use RefreshDatabase;

    /** A small manuscript PDF: title page, abstract with keywords, References page; with $sample, the sample note on each page. */
    private function manuscript(string $title, int $year, string $abstract, array $references = [], bool $sample = false): UploadedFile
    {
        $pdf = new \FPDF();
        $pdf->SetFont('Times', '', 12);
        $pages = [
            mb_strtoupper($title) . "\n\nA Capstone Project\nPresented to the Faculty of Pampanga State University\n\n{$year}",
            "ABSTRACT\n\n{$abstract}\n\nKeywords: sample, manuscript",
            "REFERENCES\n\n" . implode("\n\n", $references ?: ['Sommerville, I. (2016). Software engineering (10th ed.). Pearson.']),
        ];
        foreach ($pages as $text) {
            $pdf->AddPage();
            $pdf->MultiCell(0, 7, $text);
            if ($sample) {
                $pdf->Ln(10);
                $pdf->MultiCell(0, 6, SamplePapers::MARKER);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'manuscript');
        file_put_contents($path, $pdf->Output('S'));

        return new UploadedFile($path, Str::slug($title) . '.pdf', 'application/pdf', null, true);
    }

    /** Uploads a manuscript the way staff do: the title-page details typed in, the PDF attached, Abstract left empty. */
    private function upload(UploadedFile $pdf, string $title, int $year, string $authors, $staff)
    {
        return $this->actingAs($staff)->post('/admin/papers', [
            'type' => 'capstone', 'title' => $title, 'authors' => $authors, 'year' => $year, 'published' => '1', 'pdf' => $pdf,
        ]);
    }

    public function test_a_paper_uploaded_from_its_pdf_gets_its_abstract_keywords_citations_and_related_articles(): void
    {
        Storage::fake('local');
        $librarian = $this->user('librarian');
        $flood = 'BahaAlert: A River Water Level Monitoring and SMS Flood Warning System';
        $evacuation = 'SagipEvac: An Evacuation Center Management System for Flooded Barangays';
        $library = 'BookNook: A Mobile Book Reservation App for a Campus Library';

        // The citing paper goes first: its References page names a paper that is not uploaded yet.
        $this->upload($this->manuscript($evacuation, 2025,
            'During floods, barangay officials record evacuees on paper. SagipEvac registers flood evacuees by family, tracks the capacity of each evacuation center along the river and records relief goods for barangay officials.',
            ["Mangalindan, J., & Soliman, P. (2024). {$flood} [Capstone project]."]), $evacuation, 2025, 'Baluyut, Gwen', $librarian)->assertRedirect('/admin/papers');
        $this->upload($this->manuscript($flood, 2024,
            'Low-lying barangays along the river flood within hours during heavy rain. BahaAlert measures the river water level and sends SMS flood warnings to residents and barangay officials, giving families time to reach the evacuation center.'),
            $flood, 2024, 'Mangalindan, Jayson', $librarian)->assertRedirect('/admin/papers');
        $this->upload($this->manuscript($library, 2026,
            'Students often find that the book they need is already borrowed. BookNook lets students reserve library books from their phones and reminds them of due dates, while librarians manage the reservations.'),
            $library, 2026, 'Nacpil, Lea', $librarian)->assertRedirect('/admin/papers');

        $papers = Paper::with(['cites', 'keywords'])->get()->keyBy('title');
        // The abstract was read from the PDF (the Abstract box was left empty), and keywords were picked from it.
        $this->assertStringStartsWith('Low-lying barangays along the river flood within hours', $papers[$flood]->abstract);
        $this->assertTrue($papers->every(fn (Paper $p) => $p->keywords->isNotEmpty()));
        // The citation was read from the References page, though the cited paper was uploaded second.
        $this->assertSame([$flood], $papers[$evacuation]->cites->pluck('title')->all());
        $this->assertSame([], $papers[$library]->cites->pluck('title')->all());
        // Related articles: the two flood papers go together, the library app does not.
        $this->assertContains($papers[$evacuation]->id, RelatedPapers::for($papers[$flood]));
        $this->assertNotContains($papers[$library]->id, RelatedPapers::for($papers[$flood]));
    }

    public function test_the_command_adds_nothing_and_removes_every_paper_made_from_a_sample_pdf(): void
    {
        Storage::fake('local');
        $librarian = $this->user('librarian');
        $real = $this->paper(['title' => 'A Real Paper That Must Stay'], 'Manalo, Kevin', 'web application'); // shares an author with a sample

        // Without --remove the command adds nothing: sample papers are uploaded like any other.
        $this->artisan('archiveit:sample-papers')->assertSuccessful();
        $this->assertSame(1, Paper::count());

        // Two sample PDFs uploaded under any titles: both are found by the sample note in their text.
        $samples = ['BarangayCare: A Web-Based Health Record System' => "Manalo, Kevin\nLacson, Jerome", 'My Practice Upload of a Sample' => 'Yabut, Francis'];
        foreach ($samples as $title => $authors) {
            $this->upload($this->manuscript($title, 2025, 'Barangay health workers record check-ups in notebooks, so this sample system keeps resident health records online for the barangay health center.', [], true),
                $title, 2025, $authors, $librarian)->assertRedirect('/admin/papers');
        }
        $pdfs = Paper::whereKeyNot($real->id)->pluck('pdf_path');
        $this->assertCount(2, $pdfs);

        $this->artisan('archiveit:sample-papers', ['--remove' => true])->assertSuccessful();

        $this->assertSame([$real->id], Paper::pluck('id')->all());
        foreach ($pdfs as $path) {
            Storage::disk('local')->assertMissing($path);
        }
        $this->assertTrue(Author::where('name', 'Manalo, Kevin')->exists());    // the real paper still uses this name
        $this->assertFalse(Author::where('name', 'Lacson, Jerome')->exists());  // only a sample used this one
        $this->assertSame(['web application'], Keyword::pluck('name')->all());   // the samples' keywords went with them
    }
}
