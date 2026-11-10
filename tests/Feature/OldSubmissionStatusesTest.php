<?php

namespace Tests\Feature;

use App\Models\Paper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Student submissions were removed, so a paper is either a draft or published. Papers still marked
 * with a step of the old review (submitted, revision, approved, declined) are tidied by a migration.
 */
class OldSubmissionStatusesTest extends TestCase
{
    use RefreshDatabase;

    public function test_papers_left_in_an_old_review_step_become_drafts_and_public_ones_stay_published(): void
    {
        $this->paper(['title' => 'Waiting For Review', 'published' => false, 'status' => 'submitted']);
        $this->paper(['title' => 'Sent Back For Revision', 'published' => false, 'status' => 'revision']);
        $this->paper(['title' => 'Approved Not Yet Published', 'published' => false, 'status' => 'approved']);
        $this->paper(['title' => 'Declined Submission', 'published' => false, 'status' => 'declined']);
        $this->paper(['title' => 'Staff Draft', 'published' => false, 'status' => 'draft']);
        $this->paper(['title' => 'Public Paper', 'published' => true, 'status' => 'published']);
        $this->paper(['title' => 'Public But Marked Approved', 'published' => true, 'status' => 'approved']);

        (require database_path('migrations/2026_11_10_000001_turn_old_submission_statuses_into_drafts.php'))->up();

        $this->assertSame([
            'Waiting For Review' => 'draft',
            'Sent Back For Revision' => 'draft',
            'Approved Not Yet Published' => 'draft',
            'Declined Submission' => 'draft',
            'Staff Draft' => 'draft',
            'Public Paper' => 'published',
            'Public But Marked Approved' => 'published',
        ], Paper::orderBy('id')->pluck('status', 'title')->all());
        // Nothing is published or taken down by it.
        $this->assertSame(['Public Paper', 'Public But Marked Approved'], Paper::where('published', true)->orderBy('id')->pluck('title')->all());
    }
}
