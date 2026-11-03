<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Paper;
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
        $faculty = $this->user('faculty');
        $admin = $this->user('admin');

        $this->actingAs($student)->get('/submissions')->assertNotFound();
        $this->actingAs($student)->get('/submissions/new')->assertNotFound();
        $this->actingAs($faculty)->get('/reviews')->assertNotFound();
        $this->actingAs($admin)->get('/reviews')->assertNotFound();
        $this->actingAs($student)->get('/')->assertOk()->assertDontSee('My submissions');
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertDontSee('Waiting for adviser review')->assertSee('Drafts');
        $this->actingAs($student)->get('/dashboard')->assertRedirect('/library');
        $this->actingAs($faculty)->get('/dashboard')->assertRedirect('/library');
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin/dashboard');
    }

    private function submit($student, $adviser, array $extra = [])
    {
        return $this->actingAs($student)->post('/submissions', $extra + [
            'type' => 'thesis', 'title' => 'Flood Alert Using IoT Sensors', 'authors' => "Reyes, Ana\nCruz, Ben",
            'adviser_id' => $adviser->id, 'year' => 2025, 'abstract' => 'We built a flood alert.', 'keywords' => 'iot, flood',
            'pdf' => UploadedFile::fake()->create('thesis.pdf', 100, 'application/pdf'),
        ]);
    }

    public function test_full_cycle_submit_revise_approve_publish(): void
    {
        Storage::fake('local');
        Notification::fake();
        $student = $this->user('student');
        $adviser = $this->user('faculty');
        $admin = $this->user('admin');

        $this->submit($student, $adviser)->assertRedirect('/submissions');
        $paper = Paper::firstOrFail();
        $this->assertSame('submitted', $paper->status);
        $this->assertFalse($paper->published);
        $this->assertSame($adviser->name, $paper->adviser);
        Notification::assertSentTo($adviser, SubmissionUpdate::class, fn ($n) => $n->event === 'submitted');

        // Not public yet: guests get 404, the student and adviser can see it.
        $this->app["auth"]->forgetGuards(); // back to a guest
        $this->get("/papers/{$paper->id}")->assertNotFound();
        $this->actingAs($student)->get("/papers/{$paper->id}")->assertOk();
        $this->actingAs($adviser)->get('/reviews')->assertSee('Flood Alert Using IoT Sensors');

        // Revision needs a comment.
        $this->actingAs($adviser)->post("/reviews/{$paper->id}/decide", ['decision' => 'revision'])->assertSessionHasErrors('comments');
        $this->actingAs($adviser)->post("/reviews/{$paper->id}/decide", ['decision' => 'revision', 'comments' => 'Add a methodology chapter.'])->assertRedirect('/reviews');
        $this->assertSame('revision', $paper->fresh()->status);
        Notification::assertSentTo($student, SubmissionUpdate::class, fn ($n) => $n->event === 'revision');

        $this->actingAs($student)->get("/submissions/{$paper->id}/edit")->assertOk()->assertSee('Add a methodology chapter.');
        $this->actingAs($student)->put("/submissions/{$paper->id}", [
            'type' => 'thesis', 'title' => 'Flood Alert Using IoT Sensors', 'authors' => 'Reyes, Ana', 'adviser_id' => $adviser->id,
            'year' => 2025, 'abstract' => 'Now with methodology.', 'response' => 'Added chapter 3.',
        ])->assertRedirect('/submissions');
        $this->assertSame('submitted', $paper->fresh()->status);
        $this->assertSame(['submitted', 'revision'], $paper->reviews()->pluck('decision')->all());

        $this->actingAs($adviser)->post("/reviews/{$paper->id}/decide", ['decision' => 'approved'])->assertRedirect();
        $this->actingAs($adviser)->post("/reviews/{$paper->id}/publish")->assertForbidden(); // only admins publish
        $this->actingAs($admin)->post("/reviews/{$paper->id}/publish")->assertRedirect("/papers/{$paper->id}");

        $paper->refresh();
        $this->assertTrue($paper->published);
        $this->assertSame('published', $paper->status);
        $this->assertNotNull($paper->published_at);
        $this->get("/papers/{$paper->id}")->assertOk();
        $this->assertTrue(AuditLog::where('action', 'paper.published')->exists());
    }

    public function test_only_the_assigned_adviser_or_admin_can_review(): void
    {
        Storage::fake('local');
        Notification::fake();
        $student = $this->user('student');
        $adviser = $this->user('faculty');
        $other = $this->user('faculty');
        $this->submit($student, $adviser);
        $paper = Paper::firstOrFail();

        $this->actingAs($other)->get("/reviews/{$paper->id}")->assertForbidden();
        $this->actingAs($other)->get('/reviews')->assertDontSee($paper->title);
        $this->actingAs($student)->get('/reviews')->assertForbidden();
        $this->actingAs($this->user('admin'))->get("/reviews/{$paper->id}")->assertOk();
    }

    public function test_students_cannot_edit_others_or_approved_submissions(): void
    {
        Storage::fake('local');
        Notification::fake();
        $student = $this->user('student');
        $adviser = $this->user('faculty');
        $this->submit($student, $adviser);
        $paper = Paper::firstOrFail();

        $this->actingAs($this->user('student'))->get("/submissions/{$paper->id}/edit")->assertForbidden();
        $paper->update(['status' => 'approved']);
        $this->actingAs($student)->get("/submissions/{$paper->id}/edit")->assertForbidden();
    }

    public function test_adviser_must_be_a_faculty_account(): void
    {
        $student = $this->user('student');
        $this->submit($student, $this->user('student'))->assertSessionHasErrors('adviser_id');
        $this->assertSame(0, Paper::count());
    }

    public function test_dashboard_sends_each_role_home(): void
    {
        $this->actingAs($this->user('student'))->get('/dashboard')->assertRedirect('/submissions');
        $this->actingAs($this->user('faculty'))->get('/dashboard')->assertRedirect('/reviews');
        $this->actingAs($this->user('admin'))->get('/dashboard')->assertRedirect('/admin/dashboard');
    }

    public function test_admin_can_make_someone_faculty(): void
    {
        $admin = $this->user('admin');
        $u = $this->user('student');
        $this->actingAs($admin)->put("/admin/users/{$u->id}", ['role' => 'faculty'])->assertRedirect();
        $this->assertSame('faculty', $u->fresh()->role);
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['role' => 'student'])->assertStatus(422);
    }
}
