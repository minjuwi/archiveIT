<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The Privacy Notice (Data Privacy Act of 2012, RA 10173): a public page at /privacy, a link to it in the footer of
 * every public page, and a box on Sign up that must be ticked before an account is made. The time a student agreed
 * is saved on their account.
 */
class PrivacyNoticeTest extends TestCase
{
    use RefreshDatabase;

    private function signUp(array $extra = [])
    {
        return $this->from('/register')->post('/register', $extra + [
            'name' => 'Ana Santos', 'email' => 'ana@example.com', 'department' => 'Bachelor of Science in Information Technology',
            'password' => 'Strong123', 'password_confirmation' => 'Strong123',
        ]);
    }

    public function test_anyone_can_read_the_privacy_notice(): void
    {
        $page = $this->get('/privacy')->assertOk()
            ->assertSee('<title>Privacy Notice – ArchiveIT</title>', false)
            ->assertSee('<h1>Privacy Notice</h1>', false)
            ->assertSee('Data Privacy Act of 2012 (Republic Act No. 10173)')
            ->assertSee(config('archiveit.campus'))
            ->assertSee('National Privacy Commission');

        foreach (['What we collect', 'Why we need it', 'Who can see it', "Where it's kept", 'How long we keep it', 'Your rights'] as $heading) {
            $page->assertSee("<h2>{$heading}</h2>", false);
        }
    }

    /** Where the page's Back buttons go (one at the top, one at the bottom). */
    private function backLinks(string $html): array
    {
        preg_match_all('/<a [^>]*href="([^"]*)"[^>]*data-back[^>]*>/', $html, $links);

        return $links[1];
    }

    public function test_back_goes_to_the_page_before_on_this_site(): void
    {
        $html = $this->from('/register')->get('/privacy')->assertOk()->getContent();

        $this->assertSame([url('/register'), url('/register')], $this->backLinks($html));
        $this->assertSame(2, substr_count($html, '‹ Back</a>'));
        // In the browser it goes back in history (the page before comes back as it was), or closes the tab Sign up opened.
        $this->assertStringContainsString('history.back()', $html);
        $this->assertStringContainsString('window.close()', $html);
    }

    public function test_opened_directly_back_goes_to_the_last_page_seen_on_this_site(): void
    {
        // No page before (typed in or from a bookmark), but the visitor was just on All papers: Back goes there.
        $this->get('/browse/all/papers')->assertOk();

        $html = $this->get('/privacy')->assertOk()->getContent();

        $this->assertSame([url('/browse/all/papers'), url('/browse/all/papers')], $this->backLinks($html));
    }

    public function test_back_goes_home_when_there_is_no_page_before_on_this_site(): void
    {
        // Opened from a bookmark, from another website, or from the notice itself: Back goes to the home page.
        foreach ([null, 'https://example.com/some-page', 'http://localhost.example.com/register', url('/privacy')] as $from) {
            $this->flushHeaders();
            $request = $from ? $this->withHeader('referer', $from) : $this;
            $html = $request->get('/privacy')->assertOk()->getContent();
            $this->assertSame([route('home'), route('home')], $this->backLinks($html), (string) $from);
        }
    }

    public function test_the_notice_says_where_search_photos_go(): void
    {
        // On the live site photo search uses OCR.space, so the notice names it; with the server's own reader it doesn't.
        config(['archiveit.ocr.driver' => 'ocrspace']);
        $this->get('/privacy')->assertSee('OCR.space');

        config(['archiveit.ocr.driver' => 'tesseract']);
        $this->get('/privacy')->assertDontSee('OCR.space')->assertSee("read on ArchiveIT's own server", false);
    }

    public function test_every_public_page_links_to_it_in_the_footer(): void
    {
        foreach (['/', '/browse/all/papers', '/search/advanced', '/login', '/register', '/privacy'] as $page) {
            $this->get($page)->assertOk()->assertSee('<a href="' . route('privacy') . '" data-privacy>Privacy Notice</a>', false);
        }
    }

    public function test_the_notice_opens_in_a_window_over_the_page(): void
    {
        // Like the Abstract window: one <dialog> per public page holding the whole notice, which the Privacy Notice
        // links open (data-privacy), so nobody leaves the page they're on. Without JavaScript the links open /privacy.
        foreach (['/', '/browse/all/papers', '/register', '/privacy'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<dialog id="privacy-viewer"'), $page);

            preg_match('/<dialog id="privacy-viewer".*?<\/dialog>/s', $html, $window);
            foreach ([
                '<h2 id="pv-title" class="av-title">Privacy Notice</h2>',
                'Data Privacy Act of 2012 (Republic Act No. 10173)',
                '<h3>What we collect</h3>', "<h3>Where it's kept</h3>", '<h3>Your rights</h3>',
                'National Privacy Commission',
                'aria-label="Close">&times;</button>', 'data-pv-close>Close</button>',
            ] as $part) {
                $this->assertStringContainsString($part, $window[0], "{$page}: {$part}");
            }
        }
    }

    public function test_on_sign_up_the_window_has_an_i_agree_button(): void
    {
        // "I agree" ticks the box on the form and closes the window. Only Sign up has the box, so only it has the button.
        $this->get('/register')->assertSee('<button type="button" class="btn" data-pv-agree>I agree</button>', false);
        $this->get('/')->assertDontSee('data-pv-agree>I agree</button>', false);
    }

    public function test_sign_up_has_a_box_to_agree_to_the_notice(): void
    {
        $this->get('/register')->assertOk()
            ->assertSee('<input type="checkbox" name="privacy" value="1" required >', false)
            ->assertSee('I have read and agree to the')
            // Opens the notice in a window over the form (without JavaScript, in a new tab), so the form stays as it is.
            ->assertSee('<a href="' . route('privacy') . '" target="_blank" rel="noopener" data-privacy>Privacy Notice</a>', false);
    }

    public function test_no_account_is_made_without_ticking_the_box(): void
    {
        $this->signUp()->assertRedirect('/register')
            ->assertSessionHasErrors(['privacy' => 'Check the box to agree to the Privacy Notice.']);
        $this->signUp(['privacy' => '0'])->assertSessionHasErrors('privacy');

        $this->assertGuest();
        $this->assertFalse(User::where('email', 'ana@example.com')->exists());
    }

    public function test_the_box_stays_ticked_when_something_else_is_wrong(): void
    {
        $this->signUp(['privacy' => '1', 'password_confirmation' => 'Different123'])->assertSessionHasErrors('password');

        $this->get('/register')->assertSee('<input type="checkbox" name="privacy" value="1" required checked>', false);
    }

    public function test_the_time_the_student_agreed_is_saved_on_the_account(): void
    {
        $this->travelTo(Carbon::parse('2026-11-13 09:30:00'));

        $this->signUp(['privacy' => '1'])->assertRedirect(route('home'));

        $student = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($student);
        $this->assertSame('2026-11-13 09:30:00', $student->privacy_agreed_at->format('Y-m-d H:i:s'));
    }

    public function test_the_form_cannot_choose_its_own_agreement_time(): void
    {
        $this->travelTo(Carbon::parse('2026-11-13 09:30:00'));

        $this->signUp(['privacy' => '1', 'privacy_agreed_at' => '2001-01-01 00:00:00'])->assertRedirect(route('home'));

        $this->assertSame('2026-11-13', User::where('email', 'ana@example.com')->firstOrFail()->privacy_agreed_at->format('Y-m-d'));
    }
}
