<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Keyword;
use App\Models\Paper;
use App\Models\Program;
use App\Services\Similarity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render(): void
    {
        $admin = $this->user('admin');
        $this->paper();
        foreach (['/admin/dashboard', '/admin/papers', '/admin/audit', '/admin/import', '/admin/keywords', '/admin/authors', '/admin/users', '/admin/programs'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($this->user('faculty'))->get('/admin/dashboard')->assertForbidden();
    }

    public function test_bulk_import(): void
    {
        $admin = $this->user('admin');
        $this->paper(['title' => 'Already Here', 'year' => 2020]);
        $csv = "title,type,year,authors,adviser,program,keywords,abstract,pdf\n"
            . "Solar Dryer Monitoring,capstone,2023,\"Dela Cruz, Juan; Santos, Maria\",Prof. Reyes,BS Agriculture,\"solar, iot\",A dryer.,\n"
            . "Already Here,thesis,2020,\"Lim, Ken\",,,,,\n"
            . "Bad Type,essay,2023,\"Lim, Ken\",,,,,\n"
            . "Missing File,thesis,2023,\"Lim, Ken\",,,,,missing.pdf\n";
        $file = UploadedFile::fake()->createWithContent('papers.csv', $csv);

        $this->actingAs($admin)->post('/admin/import', ['csv' => $file, 'published' => '1'])->assertRedirect('/admin/import');
        $report = session('report');
        $this->assertSame(1, $report['created']);
        $this->assertCount(3, $report['skipped']);

        $p = Paper::where('title', 'Solar Dryer Monitoring')->firstOrFail();
        $this->assertTrue($p->published);
        $this->assertSame(['Dela Cruz, Juan', 'Santos, Maria'], $p->authors->pluck('name')->all());
        $this->assertSame('BS Agriculture', Program::find($p->program_id)->name);
        $this->assertTrue(AuditLog::where('action', 'import.csv')->exists());
    }

    public function test_merge_rename_and_delete_keywords(): void
    {
        $admin = $this->user('admin');
        $a = $this->paper([], 'Lim, Ken', 'IoT, sensors');
        $this->paper(['title' => 'Second Paper Title'], 'Lim, Ken', 'Internet of Things');
        $iot = Keyword::where('name', 'IoT')->first();
        $long = Keyword::where('name', 'Internet of Things')->first();

        $this->actingAs($admin)->post("/admin/keywords/{$long->id}/merge", ['into' => 'IoT'])->assertRedirect();
        $this->assertNull(Keyword::find($long->id));
        $this->assertSame(2, $iot->papers()->count());

        $this->actingAs($admin)->put("/admin/keywords/{$iot->id}", ['name' => 'Internet of Things (IoT)'])->assertRedirect();
        $this->assertSame('internet-of-things-iot', $iot->fresh()->slug);

        $this->actingAs($admin)->delete("/admin/keywords/{$iot->id}")->assertSessionHasErrors('name'); // still used
        $this->actingAs($admin)->post("/admin/authors/" . Author::first()->id . '/merge', ['into' => 'Nobody'])->assertSessionHasErrors('name');
        $this->assertSame(2, $a->keywords()->count());
    }

    public function test_admin_form_saves_access_and_embargo_and_logs(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/papers', [
            'type' => 'thesis', 'title' => 'Embargoed Study', 'authors' => 'Lim, Ken', 'year' => 2025,
            'access' => 'private', 'embargo_until' => now()->addYear()->toDateString(), 'published' => '1',
        ])->assertRedirect('/admin/papers');
        $p = Paper::where('title', 'Embargoed Study')->firstOrFail();
        $this->assertSame('private', $p->access);
        $this->assertTrue($p->underEmbargo());
        $this->assertSame('published', $p->status);
        $this->assertTrue(AuditLog::where('action', 'paper.created')->where('subject_id', $p->id)->exists());
    }

    public function test_similarity_finds_shared_passages(): void
    {
        $shared = 'the proposed system uses a microcontroller to read soil moisture and sends an alert to the farmer through short message service whenever the level drops below the threshold set by the user ';
        $a = $this->paper(['full_text' => str_repeat($shared, 3) . 'unrelated words about something else entirely in this first document']);
        $b = $this->paper(['title' => 'Copy', 'full_text' => $shared . str_repeat('completely different content regarding library management and book circulation records ', 4)]);
        $c = $this->paper(['title' => 'Other', 'full_text' => str_repeat('a study of customer satisfaction in local restaurants using surveys and interviews ', 5)]);

        $hits = Similarity::check($b);
        $this->assertSame($a->id, $hits[0]['id']);
        $this->assertGreaterThan(0.2, $hits[0]['score']);
        $this->assertNotContains($c->id, array_column($hits, 'id'));
    }
}
