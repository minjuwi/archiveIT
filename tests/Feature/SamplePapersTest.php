<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Keyword;
use App\Models\Paper;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SamplePapersTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_papers_are_added_once_and_removed_cleanly(): void
    {
        Storage::fake('local');
        $it = Program::create(['name' => 'Bachelor of Science in Information Technology', 'slug' => 'bsit']);
        $real = $this->paper(['title' => 'A Real Paper That Must Stay'], 'Manalo, Kevin', 'web application'); // shares an author with the samples

        $this->artisan('archiveit:sample-papers')->assertSuccessful();
        $samples = Paper::whereKeyNot($real->id)->get();
        $this->assertSame(['capstone' => 5, 'thesis' => 5], $samples->countBy('type')->sortKeys()->all());
        $care = $samples->firstWhere('title', 'BarangayCare: A Web-Based Health Record System for Barangay Health Workers');
        $this->assertSame($it->id, $care->program_id);                         // found by its name, whatever its slug
        $this->assertTrue($care->published);
        $this->assertSame([], $care->loadCount('keywords')->missingItems());   // nothing for the "Needs attention" list
        $this->assertStringContainsString('BARANGAYCARE', $care->full_text);   // text read from the generated PDF
        $this->assertStringContainsString('not a real study', $care->full_text);
        $this->assertStringStartsWith('Barangay health workers still record', $care->abstract);
        $this->assertSame(['Manalo, Kevin', 'Dizon, Patricia Mae', 'Lacson, Jerome'], $care->authors->pluck('name')->all());
        // Keywords are picked from the title and abstract like any other paper's, not the sample's typed list.
        $this->assertCount(5, $care->keywords);
        $this->assertNotContains('web application', $care->keywords->pluck('name')->all());
        Storage::disk('local')->assertExists($care->pdf_path);

        $this->artisan('archiveit:sample-papers')->assertSuccessful();          // running it again adds nothing
        $this->assertSame(11, Paper::count());

        $this->artisan('archiveit:sample-papers', ['--remove' => true])->assertSuccessful();
        $this->assertSame([$real->id], Paper::pluck('id')->all());
        Storage::disk('local')->assertMissing($care->pdf_path);
        $this->assertTrue(Author::where('name', 'Manalo, Kevin')->exists());    // the real paper still uses these
        $this->assertSame(['web application'], Keyword::pluck('name')->all());   // the samples' keywords went with them
        $this->assertFalse(Author::where('name', 'Lacson, Jerome')->exists());  // only the samples used this one
    }
}
