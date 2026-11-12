<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** "Check a title" (published papers most like a planned title) was removed: no page and no link to it. */
class TitleCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_a_title_is_gone(): void
    {
        $this->paper(['title' => 'Mobile Attendance Monitoring System']);

        $this->assertFalse(Route::has('title-check'));
        $this->get('/check-title')->assertNotFound();
        $this->get('/check-title?title=' . urlencode('Mobile Attendance'))->assertNotFound();

        // The search box keeps its Advanced search link, without "Check a title" beside it.
        $this->get('/')->assertOk()->assertSee('Advanced search')->assertDontSee('Check a title')->assertDontSee('check-title');
        $this->get('/browse/all/papers')->assertOk()->assertDontSee('Check a title');
    }
}
