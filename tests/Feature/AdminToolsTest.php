<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Paper;
use App\Services\PaperUpload;
use App\Services\Similarity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render(): void
    {
        $admin = $this->user('admin');
        $this->paper();
        foreach (['/admin/dashboard', '/admin/papers', '/admin/audit', '/admin/users', '/admin/programs'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($this->user('student'))->get('/admin/dashboard')->assertForbidden();
    }

    public function test_the_audit_log_filters_are_only_for_things_it_records(): void
    {
        // Keywords are picked automatically and authors are typed with the paper, so no audit entry is ever a
        // keyword or author action: those two filters would always be empty.
        $html = $this->actingAs($this->user('admin'))->get('/admin/audit')->assertOk()->getContent();

        foreach (['paper' => 'Papers', 'program' => 'Programs', 'user' => 'Users'] as $group => $label) {
            $this->assertStringContainsString('href="' . route('admin.audit', ['action' => $group]) . '">' . $label . '</a>', $html);
        }
        foreach (['keyword', 'author'] as $gone) {
            $this->assertStringNotContainsString(route('admin.audit', ['action' => $gone]), $html);
        }
    }

    public function test_bulk_import_is_gone(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/import')->assertNotFound();
        $this->actingAs($admin)->get('/admin/dashboard')->assertDontSee('Bulk import');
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

    public function test_similarity_ignores_standard_wording_that_many_papers_share(): void
    {
        // Every thesis has the same title-page wording; that is not copying.
        $titlePage = 'a thesis presented to the faculty of pampanga state university sto tomas campus in partial fulfillment of the requirements for the degree bachelor of science in information technology ';
        $topics = ['rice farming and irrigation schedules in small farms', 'reading comprehension of grade four pupils in public schools',
            'customer loyalty among milk tea shops along the highway', 'food safety practices of street food vendors in markets',
            'flood warnings for low lying barangays near the river', 'enrollment queues at a senior high school registrar office',
            'library visitors and borrowed books at the campus library'];
        $papers = [];
        foreach ($topics as $i => $topic) {
            $papers[] = $this->paper(['title' => "Study {$i}", 'full_text' => $titlePage . str_repeat("this study is about {$topic} and nothing else ", 3)]);
        }
        $this->assertSame([], Similarity::check($papers[0]));   // only the shared title page in common

        // A passage copied from one paper still shows, even among papers that share a title page.
        $copied = 'the river level sensor sends a reading every five minutes and the barangay officials receive a text message when the water reaches the warning level ';
        $source = $this->paper(['title' => 'Source', 'full_text' => $titlePage . $copied . 'and the source paper goes on with its own findings about rainfall']);
        $copy = $this->paper(['title' => 'Copy of source', 'full_text' => $titlePage . $copied . 'while the copy talks about something else at the end of the page']);
        $hits = Similarity::check($copy);
        $this->assertSame([$source->id], array_column($hits, 'id'));
        $this->assertGreaterThan(0.3, $hits[0]['score']);
    }

    public function test_similarity_leaves_out_the_reference_list(): void
    {
        // Two different papers that list the same sources are not copies of each other.
        $sources = 'REFERENCES Santos, R., & Cruz, J. M. (2025). AgriPresyo: A mobile price monitoring app for local vegetable farmers [Capstone project]. '
            . 'Creswell, J. W., & Creswell, J. D. (2018). Research design: Qualitative, quantitative, and mixed methods approaches. SAGE Publications.';
        $this->paper(['title' => 'First', 'full_text' => str_repeat('farmers in the first study grow rice and corn on small plots near the river ', 3) . $sources]);
        $second = $this->paper(['title' => 'Second', 'full_text' => str_repeat('pupils in the second study read short stories aloud every morning in class ', 3) . $sources]);

        $this->assertSame([], Similarity::check($second));
    }

    public function test_papers_listed_with_overlap_are_checked_again_as_more_papers_arrive(): void
    {
        $titlePage = 'a capstone project presented to the faculty of pampanga state university sto tomas campus in partial fulfillment of the requirements for the degree bachelor of science in information technology ';
        $topics = ['rice farming and irrigation schedules', 'reading comprehension of grade four pupils', 'customer loyalty among milk tea shops',
            'food safety practices of street vendors', 'flood warnings for low lying barangays', 'enrollment queues at the registrar office',
            'library visitors and borrowed books', 'water billing for a small cooperative'];
        $upload = fn (int $i) => tap($this->paper(['title' => "Project {$i}", 'full_text' => $titlePage . str_repeat("this project is about {$topics[$i]} and nothing else ", 3)]),
            fn (Paper $p) => PaperUpload::checkSimilarity($p));

        $first = $upload(0);
        $second = $upload(1);
        // With only two papers, their shared title page looks like copying...
        $this->assertSame([$first->id], array_column($second->fresh()->similarity, 'id'));

        // ...but once more papers share it, it is standard wording, and the earlier listing is cleared.
        foreach (range(2, 7) as $i) {
            $upload($i);
        }
        $this->assertSame([], $second->fresh()->similarity);
    }
}
