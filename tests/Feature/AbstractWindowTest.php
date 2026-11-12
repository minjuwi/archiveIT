<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A paper card's "Abstract" button opens a reading window (one <dialog> per page, filled from the card): the title,
 * authors, type, year and program, the abstract, and "Read the full paper" / the card's PDF button / Close.
 */
class AbstractWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_abstract_button_opens_a_reading_window(): void
    {
        $paper = $this->paper(['title' => 'Mobile Attendance Monitoring System', 'abstract' => 'An app that records attendance with QR codes.']);

        foreach (['/', '/browse/all/papers', '/search?q=attendance'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();

            $this->assertSame(1, substr_count($html, '<dialog id="abstract-viewer"'), $page);
            $this->assertStringContainsString('Read the full paper', $html);
            // The card's button opens that window (no more drop-down), and the card carries the abstract it shows.
            $this->assertStringContainsString('data-abs="abs-' . $paper->id . '" aria-haspopup="dialog">Abstract</button>', $html);
            $this->assertStringContainsString('An app that records attendance with QR codes.', $html);
            $this->assertStringNotContainsString('aria-controls="abs-', $html);
        }
    }
}
