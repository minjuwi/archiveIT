<?php

namespace Tests\Feature;

use App\Models\Paper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Client\Request as OcrRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AbstractOcrTest extends TestCase
{
    use RefreshDatabase;

    private const PAGE = "PAMPANGA STATE UNIVERSITY\n\nABSTRACT\nThis study looked at how stu-\ndents use the campus library after the new opening hours were introduced. "
        . "A survey of 120 students and interviews with five librarians showed that evening visits doubled\nand that most students prefer quiet study areas.\n\nKeywords: library, students, study habits";

    protected function setUp(): void
    {
        parent::setUp();
        config(['archiveit.ocr.driver' => 'ocrspace', 'archiveit.ocr.ocrspace_key' => 'test-key']);
    }

    private function fakeOcr(string $text): void
    {
        Http::fake(['api.ocr.space/*' => Http::response(['IsErroredOnProcessing' => false, 'ParsedResults' => [['ParsedText' => $text]]])]);
    }

    private function pdf(?string $text): UploadedFile
    {
        $f = new \FPDF();
        $f->AddPage();
        if ($text) {
            $f->SetFont('Helvetica', '', 11);
            $f->MultiCell(0, 6, $text);
        } else {
            $f->Rect(20, 20, 120, 80, 'F'); // a page with only a picture, like a scan: no text layer
        }
        $path = tempnam(sys_get_temp_dir(), 'pdf');
        $f->Output('F', $path);

        return new UploadedFile($path, 'paper.pdf', 'application/pdf', null, true);
    }

    /** A real PNG (1x1 pixel) padded to the wanted size: no GD needed, and it still passes the image file-type check. */
    private function png(string $name = 'abstract.png', int $sizeKb = 0): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, $png . str_repeat("\0", $sizeKb * 1024));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    public function test_abstract_from_a_photo_of_the_page(): void
    {
        $this->fakeOcr(self::PAGE);
        $res = $this->actingAs($this->user('librarian'))
            ->postJson('/admin/papers/abstract-image', ['image' => $this->png('abstract.png')])
            ->assertOk()->assertJson(['ok' => true, 'ocr' => true]);

        $abstract = $res->json('abstract');
        $this->assertStringStartsWith('This study looked at how students use the campus library', $abstract); // "stu-dents" mended
        $this->assertStringContainsString('evening visits doubled and that most students', $abstract);           // lines rejoined
        $this->assertStringNotContainsString('Keywords', $abstract);                                            // stops at the next section
        $this->assertStringNotContainsString('PAMPANGA', $abstract);                                            // starts at the heading
        Http::assertSent(fn (OcrRequest $r) => ! collect($r->data())->contains('name', 'filetype'));
    }

    public function test_a_photo_without_a_heading_gives_all_its_text(): void
    {
        $this->fakeOcr("Students borrowed more books after the library opened\nlonger, the study found.\n\nA second paragraph about the method.");
        $this->actingAs($this->user('admin'))
            ->postJson('/admin/papers/abstract-image', ['image' => $this->png('a.png')])
            ->assertJson(['ok' => true, 'abstract' => "Students borrowed more books after the library opened longer, the study found.\n\nA second paragraph about the method."]);
    }

    public function test_too_big_or_empty_images_get_a_clear_message(): void
    {
        $this->fakeOcr('');
        $admin = $this->user('admin');
        $this->actingAs($admin)->postJson('/admin/papers/abstract-image', ['image' => $this->png('big.png', 1500)])
            ->assertJson(['ok' => false])->assertJsonFragment(['message' => 'The OCR service only reads files up to 1 MB. Crop the photo to the abstract, or take a screenshot of just that page.']);
        Http::assertNothingSent(); // never sent when it would be refused anyway

        $this->actingAs($admin)->postJson('/admin/papers/abstract-image', ['image' => $this->png('blank.png')])
            ->assertJson(['ok' => false, 'message' => 'No text was found in the image. Try a clearer, well-lit photo of the abstract page.']);
        $this->actingAs($admin)->postJson('/admin/papers/abstract-image', ['image' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain')])
            ->assertUnprocessable();
    }

    public function test_a_scanned_pdf_is_read_with_ocr(): void
    {
        $this->fakeOcr(self::PAGE);
        $this->actingAs($this->user('admin'))->postJson('/admin/papers/abstract', ['pdf' => $this->pdf(null)])
            ->assertJson(['ok' => true, 'ocr' => true])
            ->assertJsonPath('abstract', fn ($a) => str_starts_with($a, 'This study looked at how students use the campus library'));
        Http::assertSent(fn (OcrRequest $r) => collect($r->data())->contains(fn ($part) => $part['name'] === 'filetype' && $part['contents'] === 'PDF'));
    }

    public function test_a_pdf_with_text_does_not_use_ocr(): void
    {
        Http::fake();
        $text = 'Abstract: ' . str_repeat('This capstone describes an inventory system for a school canteen. ', 4) . 'Keywords: inventory';
        $this->actingAs($this->user('admin'))->postJson('/admin/papers/abstract', ['pdf' => $this->pdf($text)])
            ->assertJson(['ok' => true])->assertJsonMissing(['ocr' => true]);
        Http::assertNothingSent();
    }

    public function test_tesseract_explains_it_cannot_read_scanned_pdfs(): void
    {
        config(['archiveit.ocr.driver' => 'tesseract']);
        $this->actingAs($this->user('admin'))->postJson('/admin/papers/abstract', ['pdf' => $this->pdf(null)])
            ->assertJson(['ok' => false])->assertJsonPath('message', fn ($m) => str_contains($m, 'photo or screenshot of the abstract page'));
    }

    public function test_saving_a_scanned_pdf_without_an_abstract_fills_it_with_ocr(): void
    {
        Storage::fake('local');
        $this->fakeOcr(self::PAGE);
        $this->actingAs($this->user('librarian'))->post('/admin/papers', [
            'type' => 'thesis', 'title' => 'Library Hours Study', 'authors' => 'Lim, Ken', 'year' => 2025, 'abstract' => '',
            'pdf' => $this->pdf(null),
        ])->assertRedirect('/admin/papers');

        $p = Paper::where('title', 'Library Hours Study')->firstOrFail();
        $this->assertStringStartsWith('This study looked at how students use the campus library', $p->abstract);
        $this->assertStringContainsString('PAMPANGA STATE UNIVERSITY', $p->full_text); // the scan is searchable too
    }

    public function test_an_abstract_typed_by_hand_is_never_replaced_on_save(): void
    {
        Storage::fake('local');
        $this->fakeOcr(self::PAGE);
        $this->actingAs($this->user('admin'))->post('/admin/papers', [
            'type' => 'thesis', 'title' => 'Typed Abstract Paper', 'authors' => 'Lim, Ken', 'year' => 2025, 'abstract' => 'My own abstract.',
            'pdf' => $this->pdf(null),
        ]);
        $this->assertSame('My own abstract.', Paper::where('title', 'Typed Abstract Paper')->value('abstract'));
    }

    public function test_a_text_pdf_fills_an_empty_abstract_on_save(): void
    {
        Storage::fake('local');
        Http::fake();
        $abstract = str_repeat('This capstone describes an inventory system for a school canteen. ', 4);
        $this->actingAs($this->user('admin'))->post('/admin/papers', [
            'type' => 'capstone', 'title' => 'Canteen Inventory', 'authors' => 'Lim, Ken', 'year' => 2024, 'abstract' => '',
            'pdf' => $this->pdf("Abstract: {$abstract}Keywords: inventory"),
        ]);
        $this->assertStringStartsWith('This capstone describes an inventory system', (string) Paper::where('title', 'Canteen Inventory')->value('abstract'));
        Http::assertNothingSent(); // text PDFs never need OCR
    }

    public function test_only_staff_can_use_it(): void
    {
        $this->actingAs($this->user('student'))->postJson('/admin/papers/abstract-image', ['image' => $this->png('a.png')])->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/admin/papers/new')->assertOk()
            ->assertSee('Scan abstract from a photo')->assertSee('Paste a screenshot of the abstract here');
    }
}
