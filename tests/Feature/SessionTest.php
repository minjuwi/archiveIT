<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(string $email, string $password)
    {
        $this->app['auth']->forgetGuards();
        $this->get('/login');

        return $this->post('/login', ['login' => $email, 'password' => $password]);
    }

    public function test_signed_in_users_are_sent_away_from_the_sign_in_pages(): void
    {
        $student = $this->user('student', ['password' => 'Strong123']);
        $this->actingAs($student)->get('/login')->assertRedirect('http://localhost');
        $this->actingAs($student)->get('/register')->assertRedirect('http://localhost');
        $this->actingAs($student)->get('/admin/login')->assertRedirect('http://localhost');
        $this->actingAs($student)->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'id_number' => '9', 'department' => 'IT', 'password' => 'Strong123', 'password_confirmation' => 'Strong123'])
            ->assertRedirect('http://localhost');
        $this->assertFalse(User::where('email', 'x@example.com')->exists()); // no second account from a signed-in browser

        $this->flushSession(); // a different person, so a different browser session
        $this->actingAs($this->user('admin'))->get('/login')->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');
        $this->app['auth']->forgetGuards();
        $this->get('/login')->assertOk(); // guests still get the form
    }

    public function test_changing_the_password_signs_out_other_devices_but_not_this_one(): void
    {
        $u = $this->user('student', ['email' => 'dev@example.com', 'password' => 'Strong123']);

        // This device changes the password and stays signed in.
        $this->signIn('dev@example.com', 'Strong123');
        $this->get('/library')->assertOk();
        $this->put('/account/password', ['current_password' => 'Strong123', 'password' => 'Better123', 'password_confirmation' => 'Better123']);
        $this->app['auth']->forgetGuards();
        $this->get('/library')->assertOk();

        // Another device changes it: this session is now signed out.
        $u->fresh()->forceFill(['password' => 'Other1234'])->save();
        $this->app['auth']->forgetGuards();
        $this->get('/library')->assertRedirect('/login');
        $this->app['auth']->forgetGuards();
        $this->assertGuest();
    }

    public function test_an_expired_page_goes_back_with_a_message_instead_of_error_419(): void
    {
        Route::middleware('web')->post('/_test/expired', fn () => throw new TokenMismatchException('CSRF token mismatch.'));

        $this->from('/search/advanced')->post('/_test/expired', ['q' => 'iot', 'password' => 'Secret123'])
            ->assertRedirect('/search/advanced')
            ->assertSessionHas('status', 'This page was open too long, so that was not saved. Please try again.');
        $this->assertSame('iot', session()->getOldInput('q'));
        $this->assertNull(session()->getOldInput('password')); // passwords are never put back into a form

        $this->postJson('/_test/expired')->assertStatus(419)->assertJson(['ok' => false]);
    }

    public function test_signed_in_pages_are_not_kept_by_the_browser(): void
    {
        $this->actingAs($this->user())->get('/library')->assertOk();
        $this->assertStringContainsString('no-store', $this->actingAs($this->user())->get('/library')->headers->get('Cache-Control'));
        $this->app['auth']->forgetGuards();
        $this->assertStringNotContainsString('no-store', (string) $this->get('/')->headers->get('Cache-Control'));
    }

    public function test_the_session_ends_when_the_browser_closes(): void
    {
        $this->assertTrue(config('session.expire_on_close'));
        $this->user('student', ['email' => 'c@example.com', 'password' => 'Strong123']);
        $cookie = $this->signIn('c@example.com', 'Strong123')->getCookie(config('session.cookie'), false);
        $this->assertSame(0, $cookie->getExpiresTime()); // a browser-session cookie, gone when the browser closes
    }

    public function test_the_sign_in_page_explains_why_it_appeared(): void
    {
        $this->get('/library')->assertRedirect('/login');
        $this->get('/login')->assertSee('Please sign in to continue.');
    }
}
