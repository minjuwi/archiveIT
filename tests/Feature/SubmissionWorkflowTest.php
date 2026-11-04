<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Paper;
use App\Models\User;
use App\Notifications\SubmissionUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmissionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['archiveit.submissions' => true]);
    }

    public function test_everything_is_hidden_when_turned_off(): void
    {
        config(['archiveit.submissions' => false]);
        $student = $this->user('student');
        $librarian = $this->user('librarian');
        $admin = $this->user('admin');

        $this->actingAs($student)->get('/submissions')->assertNotFound();
        $this->actingAs($student)->get('/submissions/new')->assertNotFound();
        $this->actingAs($librarian)->get('/reviews')->assertNotFound();
        $this->actingAs($admin)->get('/reviews')->assertNotFound();
        $this->actingAs($student)->get('/')->assertOk()->assertDontSee('My submissions');
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertDontSee('Waiting for adviser review')->assertDontSee('>Submissions</a>', false)->assertSee('Drafts');
        $this->actingAs($student)->get('/dashboard')->assertRedirect('/library');
        $this->actingAs($librarian)->get('/dashboard')->assertRedirect('/admin/dashboard');
    }

    private function submit($student, array $extra = [])
    {
        return $this->actingAs($student)->post('/submissions', $extra + [
            'type' => 'thesis', 'title' => 'Flood Alert Using IoT Sensors', 'authors' => "Reyes, Ana\nCruz, Ben",
            'adviser' => 'Prof. Liza Reyes', 'year' => 2025, 'abstract' => 'We built a flood alert.', 'keywords' => 'iot, flood',
            'pdf' => UploadedFile::fake()->create('thesis.pdf', 100, 'application/pdf'),
        ]);
    }

    public function test_full_cycle_submit_revise_approve_publish_by_a_librarian(): void
    {
        Storage::fake('local');
        Notification::fake();
        $student = $this->user('student');
        $librarian = $this->user('librarian');
        $admin = $this->user('admin');

        $this->submit($student)->assertRedirect('/submissions');
        $paper = Paper::firstOrFail();
        $this->assertSame('submitted', $paper->status);
        $this->assertFalse($paper->published);
        $this->assertSame('Prof. Liza Reyes', $paper->adviser); // typed by the student, printed on the paper
        Notification::assertSentTo([$librarian, $admin], SubmissionUpdate::class, fn ($n) => $n->event === 'submitted');

        // Not public yet: guests get 404, the student and the library staff can see it.
        $this->app['auth']->forgetGuards();
        $this->get("/papers/{$paper->id}")->assertNotFound();
        $this->actingAs($student)->get("/papers/{$paper->id}")->assertOk();
        $this->actingAs($librarian)->get('/reviews')->assertOk()->assertSee('Flood Alert Using IoT Sensors')->assertSee('Prof. Liza Reyes');

        // Revision needs a comment.
        $this->actingAs($librarian)->post("/reviews/{$paper->id}/decide", ['decision' => 'revision'])->assertSessionHasErrors('comments');
        $this->actingAs($librarian)->post("/reviews/{$paper->id}/decide", ['decision' => 'revision', 'comments' => 'Add the approval sheet page.'])->assertRedirect('/reviews');
        $this->assertSame('revision', $paper->fresh()->status);
        Notification::assertSentTo($student, SubmissionUpdate::class, fn ($n) => $n->event === 'revision');

        $this->actingAs($student)->get("/submissions/{$paper->id}/edit")->assertOk()->assertSee('Add the approval sheet page.');
        $this->actingAs($student)->put("/submissions/{$paper->id}", [
            'type' => 'thesis', 'title' => 'Flood Alert Using IoT Sensors', 'authors' => 'Reyes, Ana', 'adviser' => 'Prof. Liza Reyes',
            'year' => 2025, 'abstract' => 'Now with the approval sheet.', 'response' => 'Added it as page 2.',
        ])->assertRedirect('/submissions');
        $this->assertSame('submitted', $paper->fresh()->status);
        $this->assertSame(['submitted', 'revision'], $paper->reviews()->pluck('decision')->all());

        $this->actingAs($librarian)->post("/reviews/{$paper->id}/decide", ['decision' => 'approved'])->assertRedirect();
        $this->actingAs($librarian)->post("/reviews/{$paper->id}/publish")->assertRedirect("/papers/{$paper->id}"); // librarians publish now

        $paper->refresh();
        $this->assertTrue($paper->published);
        $this->assertSame('published', $paper->status);
        $this->assertNotNull($paper->published_at);
        $this->app['auth']->forgetGuards();
        $this->get("/papers/{$paper->id}")->assertOk();
        $this->assertTrue(AuditLog::where('action', 'paper.published')->where('user_id', $librarian->id)->exists());
    }

    public function test_only_library_staff_can_review(): void
    {
        Storage::fake('local');
        Notification::fake();
        $student = $this->user('student');
        $this->submit($student);
        $paper = Paper::firstOrFail();

        $this->actingAs($this->user('student'))->get('/reviews')->assertForbidden();
        $this->actingAs($student)->get("/reviews/{$paper->id}")->assertForbidden();
        $this->actingAs($student)->post("/reviews/{$paper->id}/decide", ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($this->user('librarian'))->get("/reviews/{$paper->id}")->assertOk();
        $this->actingAs($this->user('admin'))->get("/reviews/{$paper->id}")->assertOk();
    }

    public function test_publishing_needs_an_approved_submission(): void
    {
        Storage::fake('local');
        Notification::fake();
        $this->submit($this->user('student'));
        $paper = Paper::firstOrFail();
        $this->actingAs($this->user('librarian'))->post("/reviews/{$paper->id}/publish")->assertForbidden();
        $this->assertFalse($paper->fresh()->published);
    }

    public function test_students_cannot_edit_others_or_approved_submissions(): void
    {
        Storage::fake('local');
        Notification::fake();
        $student = $this->user('student');
        $this->submit($student);
        $paper = Paper::firstOrFail();

        $this->actingAs($this->user('student'))->get("/submissions/{$paper->id}/edit")->assertForbidden();
        $paper->update(['status' => 'approved']);
        $this->actingAs($student)->get("/submissions/{$paper->id}/edit")->assertForbidden();
    }

    public function test_the_adviser_name_is_required(): void
    {
        $this->submit($this->user('student'), ['adviser' => ''])->assertSessionHasErrors('adviser');
        $this->assertSame(0, Paper::count());
    }

    public function test_dashboard_sends_each_role_home(): void
    {
        $this->actingAs($this->user('student'))->get('/dashboard')->assertRedirect('/submissions');
        $this->actingAs($this->user('librarian'))->get('/dashboard')->assertRedirect('/admin/dashboard');
        $this->actingAs($this->user('admin'))->get('/dashboard')->assertRedirect('/admin/dashboard');
        $this->actingAs($this->user('admin'))->get('/admin/dashboard')->assertSee('>Submissions</a>', false);
    }

    public function test_the_faculty_role_is_gone(): void
    {
        $this->assertSame(['student', 'librarian', 'admin'], array_keys(User::ROLES));
        $admin = $this->user('admin');
        $u = $this->user('student');
        $this->actingAs($admin)->put("/admin/users/{$u->id}", ['role' => 'faculty'])->assertSessionHasErrors('role');
        $this->assertSame('student', $u->fresh()->role);
        $this->actingAs($admin)->get('/admin/users')->assertDontSee('>Faculty</option>', false);
    }
}
