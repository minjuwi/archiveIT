<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin > Papers > Delete opens a pop-up that asks for the admin's own password, like Delete account on the Users page.
 * Deleting is permanent (the PDF is erased too), so a misclick or someone at an unattended laptop can't do it.
 */
class DeletePaperTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_paper_is_only_deleted_with_the_admins_password(): void
    {
        $admin = $this->user('admin', ['password' => 'Strong123']);
        $paper = $this->paper();
        $bag = "delete-paper-{$paper->id}";

        // No password, or the wrong one: nothing is deleted, and the pop-up says why.
        $this->actingAs($admin)->from('/admin/papers')->delete(route('admin.papers.destroy', $paper))
            ->assertRedirect('/admin/papers')
            ->assertSessionHasErrorsIn($bag, ['current_password' => 'Enter your own password to confirm it\'s you.']);
        $this->from('/admin/papers')->delete(route('admin.papers.destroy', $paper), ['current_password' => 'Wrong1234'])
            ->assertSessionHasErrorsIn($bag, ['current_password' => 'That isn\'t your password.']);
        $this->assertModelExists($paper);

        // The right password deletes it, and the audit log records it.
        $this->delete(route('admin.papers.destroy', $paper), ['current_password' => 'Strong123'])
            ->assertRedirect(route('admin.papers.index'))->assertSessionHas('status', 'Paper deleted.');
        $this->assertModelMissing($paper);
        $this->assertDatabaseHas('audit_logs', ['action' => 'paper.deleted']);
    }

    public function test_the_papers_list_opens_a_password_pop_up_instead_of_a_plain_ok_box(): void
    {
        $paper = $this->paper();

        $html = $this->actingAs($this->user('admin'))->get('/admin/papers')->assertOk()->getContent();

        $this->assertStringContainsString('data-open="delete-paper-' . $paper->id . '">Delete</button>', $html);
        $this->assertStringContainsString('<dialog id="delete-paper-' . $paper->id . '" class="confirm-box"', $html);
        $this->assertStringContainsString('name="current_password" autocomplete="current-password" required>', $html);
        $this->assertStringContainsString('>Delete paper</button>', $html);
        $this->assertStringNotContainsString("confirm('Delete this paper?", $html);
        // The warning reads as a sentence (no template code showing), and mentions the PDF only when there is one.
        $this->assertStringContainsString("It's removed from ArchiveIT for everyone.", $html);
        $this->assertStringNotContainsString('@if', $html);
        $this->assertStringNotContainsString('PDF file is erased', $html);

        $paper->forceFill(['pdf_path' => 'papers/test.pdf'])->save();
        $this->get('/admin/papers')->assertSee('Its PDF file is erased too.');
    }

    public function test_after_a_wrong_password_the_pop_up_opens_again_with_the_message(): void
    {
        $paper = $this->paper();
        $this->actingAs($this->user('admin', ['password' => 'Strong123']))
            ->from('/admin/papers')->delete(route('admin.papers.destroy', $paper), ['current_password' => 'Wrong1234']);

        $html = $this->get('/admin/papers')->assertSee("That isn't your password.")->getContent();

        $this->assertMatchesRegularExpression('/<dialog id="delete-paper-' . $paper->id . '"[^>]*data-open-now/', $html);
    }

    public function test_librarians_still_cannot_delete_papers(): void
    {
        $paper = $this->paper();
        $this->actingAs($this->user('librarian', ['password' => 'Strong123']));

        $this->delete(route('admin.papers.destroy', $paper), ['current_password' => 'Strong123'])->assertForbidden();
        $this->get('/admin/papers')->assertOk()->assertDontSee('delete-paper-' . $paper->id, false);
        $this->assertModelExists($paper);
    }
}
