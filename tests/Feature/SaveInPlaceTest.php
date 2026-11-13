<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Save / ★ Saved on paper cards and paper pages saves without reloading the page, so you stay where you were, and a
 * short pop-up at the bottom of the screen says it worked. Without JavaScript the button still works the old way.
 */
class SaveInPlaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_answers_the_page_without_leaving_it(): void
    {
        $student = $this->user('student');
        $paper = $this->paper();

        $this->actingAs($student)->postJson(route('library.toggle', $paper))
            ->assertOk()->assertExactJson(['saved' => true, 'message' => 'Saved to your library.']);
        $this->assertTrue($student->library()->whereKey($paper->id)->exists());

        $this->postJson(route('library.toggle', $paper))
            ->assertOk()->assertExactJson(['saved' => false, 'message' => 'Removed from your library.']);
        $this->assertFalse($student->library()->whereKey($paper->id)->exists());
    }

    public function test_without_javascript_the_button_still_works(): void
    {
        $paper = $this->paper();

        $this->actingAs($this->user('student'))->from('/browse/all/papers')->post(route('library.toggle', $paper))
            ->assertRedirect('/browse/all/papers')->assertSessionHas('status', 'Saved to your library.');
    }

    public function test_an_unpublished_paper_cannot_be_saved(): void
    {
        $draft = $this->paper(['title' => 'Unfinished Draft Study', 'published' => false, 'status' => 'draft']);

        $this->actingAs($this->user('student'))->postJson(route('library.toggle', $draft))->assertNotFound();
    }

    public function test_the_save_buttons_save_in_place(): void
    {
        $paper = $this->paper();
        $action = 'method="POST" action="' . route('library.toggle', $paper) . '" data-save>';
        $this->actingAs($this->user('student'));

        $this->get('/')->assertSee('<form ' . $action, false);                                       // paper cards
        $this->get(route('papers.show', $paper))->assertSee('<form class="inline-form" ' . $action, false); // the paper page
    }

    public function test_my_library_can_show_its_empty_message_without_reloading(): void
    {
        // Removing the last saved paper on My library swaps the list for this message in place, so the pop-up stays.
        $student = $this->user('student');
        $student->library()->attach($this->paper()->id);

        $this->actingAs($student)->get('/library')->assertOk()
            ->assertSee('<template id="library-empty"><div class="empty"><p class="empty-title">Nothing saved yet</p>', false);

        $student->library()->detach();
        $this->get('/library')->assertSee('Nothing saved yet')->assertDontSee('<template id="library-empty">', false);
    }

    public function test_signed_in_pages_have_the_pop_up(): void
    {
        // Empty until something is saved; role="status" lets screen readers read the message out.
        $popUp = '<div id="toast" class="toast" role="status" aria-live="polite" data-library="' . route('library.index') . '"></div>';

        $this->get('/')->assertDontSee('id="toast"', false); // guests have no Save buttons, only "Sign in to save"
        $this->actingAs($this->user('student'))->get('/')->assertSee($popUp, false);
    }
}
