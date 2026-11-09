<?php

namespace Tests\Feature;

use App\Services\TitleCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Check a title": published papers whose titles are most like a planned title, before title defense. */
class TitleCheckTest extends TestCase
{
    use RefreshDatabase;

    private function sampleArchive(): void
    {
        $this->paper(['title' => 'AgriPresyo: A Mobile Price Monitoring App for Local Vegetable Farmers'], 'Santos, Rhea', 'mobile app, price monitoring, agriculture');
        $this->paper(['title' => 'BarangayCare: A Web-Based Health Record System for Barangay Health Workers'], 'Manalo, Kevin', 'health records, web application');
        $this->paper(['title' => 'LibTrack: A QR Code-Based Library Attendance and Book Borrowing System'], 'Garcia, Mark', 'QR code, library system, attendance monitoring, web application');
    }

    /** Ten "web-based system" titles plus one paper about vegetables. */
    private function manySystems(): void
    {
        foreach (['Enrollment', 'Payroll', 'Clinic', 'Voting', 'Scheduling', 'Grading', 'Reservation', 'Ticketing', 'Alumni', 'Canteen'] as $what) {
            $this->paper(['title' => "A Web-Based {$what} System"], 'Cruz, Ana', '');
        }
        $this->paper(['title' => 'Vegetable Price Tracker'], 'Reyes, Ben', '');
    }

    private function check(string $title)
    {
        return $this->get('/check-title?title=' . urlencode($title))->assertOk();
    }

    public function test_the_page_is_linked_under_the_home_search_bar_and_opens_with_a_title_box(): void
    {
        $this->get('/')->assertOk()->assertSee('href="http://localhost/check-title"', false);
        $this->get('/check-title')->assertOk()->assertSee('name="title"', false);
        $this->get('/check-title?title=')->assertOk();
    }

    public function test_a_planned_title_shows_the_paper_on_the_same_topic_with_the_shared_words(): void
    {
        $this->sampleArchive();

        $this->check('Mobile App for Monitoring Vegetable Prices in Public Markets')
            ->assertSeeInOrder(['Very similar', 'AgriPresyo: A Mobile Price Monitoring App for Local Vegetable Farmers'])
            ->assertSee('Matching words: mobile, app, monitoring, vegetable, prices') // the student's own words; "prices" matched "Price"
            ->assertDontSee('BarangayCare'); // nothing in common
    }

    public function test_rare_words_count_more_than_words_every_title_has(): void
    {
        $this->manySystems();

        $matches = TitleCheck::matches('Web-Based Vegetable Inventory System');

        // Three shared common words ("web", "based", "system") must not beat one shared rare word ("vegetable").
        $this->assertSame('Vegetable Price Tracker', $matches[0]['paper']->title);
    }

    public function test_a_partial_match_is_listed_as_related_not_very_similar(): void
    {
        $this->manySystems();

        $this->check('Web-Based Vegetable Inventory System')
            ->assertSeeInOrder(['Related', 'Vegetable Price Tracker'])
            ->assertDontSee('Very similar');
    }

    public function test_filler_words_alone_match_nothing(): void
    {
        $this->paper(['title' => 'The Use of a Study Guide'], 'Cruz, Ana', '');

        $this->assertSame([], TitleCheck::matches('A Study of the Use of'));
    }

    public function test_drafts_and_submissions_are_never_shown(): void
    {
        $draft = $this->paper(['title' => 'Mobile Attendance Monitoring System', 'published' => false, 'status' => 'submitted'], 'Cruz, Ana', 'attendance');

        $this->assertSame([], TitleCheck::matches('Mobile Attendance Monitoring System'));
        $this->check('Mobile Attendance Monitoring System')->assertDontSee(route('papers.show', $draft));
    }
}
