<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Student submissions and staff reviews were removed: library staff add every paper themselves. */
class SubmissionsRemovedTest extends TestCase
{
    use RefreshDatabase;

    public function test_there_are_no_submission_or_review_pages_even_with_the_old_switch_on(): void
    {
        config(['archiveit.submissions' => true]); // what ARCHIVEIT_SUBMISSIONS=true used to turn on

        $student = $this->user('student');
        $this->actingAs($student)->get('/submissions')->assertNotFound();
        $this->actingAs($student)->get('/submissions/new')->assertNotFound();
        $this->actingAs($student)->get('/')->assertOk()->assertDontSee('My submissions');

        $this->flushSession();
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/reviews')->assertNotFound();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertDontSee('Waiting for review')
            ->assertDontSee('href="http://localhost/reviews"', false);
    }

    public function test_a_student_cannot_see_an_unpublished_paper_or_a_private_pdf_they_once_submitted(): void
    {
        Storage::fake(config('archiveit.pdf_disk'));
        Storage::disk(config('archiveit.pdf_disk'))->put('papers/private.pdf', '%PDF-1.4 test');
        $student = $this->user('student');
        $unpublished = $this->paper(['title' => 'An Unpublished Paper', 'published' => false, 'status' => 'submitted']);
        $private = $this->paper(['title' => 'A Private Paper', 'access' => 'private', 'pdf_path' => 'papers/private.pdf']);
        foreach ([$unpublished, $private] as $paper) {
            $paper->forceFill(['submitted_by' => $student->id])->save(); // from before submissions were removed
        }

        $this->actingAs($student)->get("/papers/{$unpublished->id}")->assertNotFound();
        $this->actingAs($student)->get("/papers/{$private->id}/pdf")->assertForbidden();
        $this->actingAs($this->user('librarian'))->get("/papers/{$private->id}/pdf")->assertOk(); // library staff still can
    }
}
