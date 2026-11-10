<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Paper;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibrarianTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarians_manage_the_collection(): void
    {
        $lib = $this->user('librarian');
        foreach (['/admin/dashboard', '/admin/papers', '/admin/papers/new', '/admin/programs', '/admin/keywords'] as $url) {
            $this->actingAs($lib)->get($url)->assertOk();
        }

        $this->actingAs($lib)->post('/admin/papers', [
            'type' => 'thesis', 'title' => 'Shelved Study', 'authors' => 'Lim, Ken', 'year' => 2024, 'published' => '1',
        ])->assertRedirect('/admin/papers');
        $p = Paper::where('title', 'Shelved Study')->firstOrFail();
        $this->assertTrue($p->published);
        $this->assertTrue(AuditLog::where('action', 'paper.created')->where('user_id', $lib->id)->exists()); // recorded under their name

        $this->actingAs($lib)->put("/admin/papers/{$p->id}", ['type' => 'thesis', 'title' => 'Shelved Study', 'authors' => 'Lim, Ken', 'year' => 2024])
            ->assertRedirect('/admin/papers');
        $this->assertFalse($p->fresh()->published); // unpublishing instead of deleting
        $this->actingAs($lib)->post('/admin/programs', ['name' => 'BS Library Science'])->assertRedirect();
    }

    public function test_librarians_cannot_delete_papers_or_manage_users(): void
    {
        $lib = $this->user('librarian');
        $p = $this->paper();
        $student = $this->user('student');

        $this->actingAs($lib)->delete("/admin/papers/{$p->id}")->assertForbidden();
        $this->assertNotNull($p->fresh());
        $this->actingAs($lib)->get('/admin/users')->assertForbidden();
        // Roles can't be changed on the website at all (only `php artisan archiveit:role` on the server).
        $this->actingAs($lib)->put("/admin/users/{$student->id}", ['role' => 'admin'])->assertNotFound();
        $this->actingAs($lib)->put("/admin/users/{$lib->id}", ['role' => 'admin'])->assertNotFound(); // cannot promote themselves
        $this->assertSame('librarian', $lib->fresh()->role);
        $this->actingAs($lib)->get('/admin/audit')->assertForbidden();

        $page = $this->actingAs($lib)->get('/admin/papers')->assertOk();
        $page->assertDontSee('>Delete</button>', false)->assertDontSee('>Users</a>', false)->assertDontSee('>Audit log</a>', false);
        $this->actingAs($lib)->get('/admin/dashboard')->assertDontSee('Recent activity');
    }

    public function test_librarians_see_drafts_and_restricted_pdfs(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('papers/x.pdf', '%PDF-1.4 test');
        $lib = $this->user('librarian');
        $draft = $this->paper(['title' => 'Draft One', 'published' => false, 'status' => 'draft', 'pdf_path' => 'papers/x.pdf']);
        $private = $this->paper(['title' => 'Private One', 'access' => 'private', 'pdf_path' => 'papers/x.pdf']);

        $this->actingAs($lib)->get("/papers/{$draft->id}")->assertOk()->assertSee('Edit paper');
        $this->actingAs($lib)->get("/papers/{$draft->id}/pdf")->assertOk();
        $this->actingAs($lib)->get("/papers/{$private->id}/pdf")->assertOk();
        $this->actingAs($this->user('student'))->get("/papers/{$private->id}/pdf")->assertForbidden(); // still private for others
    }

    public function test_librarians_sign_in_to_the_admin_panel(): void
    {
        $this->user('librarian', ['email' => 'lib@example.com', 'password' => 'Books12345']);
        foreach (['/login', '/admin/login'] as $page) {
            $this->app['auth']->forgetGuards();
            $this->flushSession();
            $this->get($page);
            $this->post($page, ['login' => 'lib@example.com', 'password' => 'Books12345'])->assertRedirect('/admin/dashboard');
        }
        $this->get('/')->assertSee('Manage papers');

        $this->flushSession(); // a different person, so a different browser session
        $this->actingAs($this->user('student'))->get('/admin/dashboard')->assertForbidden(); // other roles still kept out
    }

    public function test_someone_made_a_librarian_with_the_server_command_can_manage_papers(): void
    {
        $this->user('admin');
        $u = $this->user('student', ['email' => 'new.librarian@example.com']);
        $this->artisan('archiveit:role', ['email' => 'new.librarian@example.com', 'role' => 'librarian'])->assertSuccessful();
        $this->assertTrue(User::find($u->id)->isStaff());
        $this->actingAs($u->fresh())->get('/admin/papers')->assertOk();
    }
}
