<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email, string $password, string $next = '')
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/login' . ($next !== '' ? '?next=' . urlencode($next) : ''));

        return $this->post('/login', ['login' => $email, 'password' => $password]);
    }

    public function test_login_only_returns_to_pages_on_this_site(): void
    {
        $this->user('student', ['email' => 's@example.com', 'password' => 'Strong123']);
        foreach (['http://localhost.evil.example/x', 'http://localhost@evil.example/x', 'https://evil.example/x', '//evil.example/x'] as $bad) {
            $this->login('s@example.com', 'Strong123', $bad)->assertRedirect('http://localhost');
        }
        $this->login('s@example.com', 'Strong123', 'http://localhost/library')->assertRedirect('http://localhost/library');
    }

    public function test_admins_sign_in_on_the_staff_page_only(): void
    {
        $this->user('admin', ['email' => 'boss@example.com', 'password' => 'Admin12345']);
        $this->user('student', ['email' => 'kid@example.com', 'password' => 'Strong123']);
        $this->login('boss@example.com', 'Admin12345')
            ->assertSessionHasErrors(['login' => 'This is a staff account. Use Staff sign in below.']);
        $this->assertGuest();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/admin/login');
        $this->post('/admin/login', ['login' => 'boss@example.com', 'password' => 'Admin12345'])->assertRedirect('/admin/dashboard');

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/admin/login');
        $this->post('/admin/login', ['login' => 'kid@example.com', 'password' => 'Strong123'])->assertSessionHasErrors('login'); // still admins only
    }

    public function test_weak_password_must_be_changed_before_anything_else(): void
    {
        $u = $this->user('student', ['email' => 'weak@example.com']); // factory password is "password"
        $this->login('weak@example.com', 'password')->assertRedirect('/account/password');
        $this->get('/')->assertRedirect('/account/password');
        $this->get('/library')->assertRedirect('/account/password');
        $this->get('/account/password')->assertOk()->assertSee('too easy to guess');

        $this->put('/account/password', ['current_password' => 'password', 'password' => 'Better123', 'password_confirmation' => 'Better123'])
            ->assertRedirect('http://localhost');
        $this->get('/library')->assertOk(); // released
        $this->assertTrue(Hash::check('Better123', $u->fresh()->password));
        $this->assertFalse(Hash::check('password', $u->fresh()->password));
    }

    public function test_change_password_rules(): void
    {
        $u = $this->user('student', ['password' => 'Strong123']);
        $this->actingAs($u)->put('/account/password', ['current_password' => 'wrong', 'password' => 'Better123', 'password_confirmation' => 'Better123'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($u)->put('/account/password', ['current_password' => 'Strong123', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');
        $this->actingAs($u)->put('/account/password', ['current_password' => 'Strong123', 'password' => 'Strong123', 'password_confirmation' => 'Strong123'])
            ->assertSessionHasErrors('password');
        $this->actingAs($u)->put('/account/password', ['current_password' => 'Strong123', 'password' => 'Better123', 'password_confirmation' => 'Other123'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Strong123', $u->fresh()->password));
        $this->get('/account/password')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get('/account/password')->assertRedirect('/login');
    }

    public function test_registration_rejects_weak_passwords(): void
    {
        $form = ['name' => 'Ana', 'email' => 'ana@example.com', 'department' => 'BSIT', 'privacy' => '1'];
        $this->post('/register', $form + ['password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrors('password');
        $this->post('/register', $form + ['password' => '12345678', 'password_confirmation' => '12345678'])->assertSessionHasErrors('password');
        $this->post('/register', $form + ['password' => 'Strong123', 'password_confirmation' => 'Strong123'])->assertRedirect();
        $this->assertSame('student', User::where('email', 'ana@example.com')->value('role'));
    }

    public function test_security_headers(): void
    {
        $page = $this->get('/');
        $page->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'self'", $page->headers->get('Content-Security-Policy'));
        $this->assertFalse($page->headers->has('Strict-Transport-Security')); // plain http in tests
        $this->get('/no-such-page')->assertNotFound()->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        Storage::fake('local');
        Storage::disk('local')->put('papers/a.pdf', '%PDF-1.4 test');
        config(['archiveit.pdf_requires_login' => false]);
        $p = $this->paper(['pdf_path' => 'papers/a.pdf']);
        $pdf = $this->get("/papers/{$p->id}/pdf")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertFalse($pdf->headers->has('Content-Security-Policy')); // the PDF viewer is left alone
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_image_search_needs_sign_in(): void
    {
        $this->postJson('/search/image')->assertUnauthorized();
        $this->get('/')->assertSee('Sign in to search by image');
        $this->actingAs($this->user())->postJson('/search/image')->assertUnprocessable(); // signed in: normal validation
    }

    public function test_seeder_never_uses_a_default_admin_password(): void
    {
        config(['archiveit.admin_password' => null, 'archiveit.teachers' => []]);
        $this->seed();
        $this->assertFalse(User::where('role', 'admin')->exists());

        config(['archiveit.admin_password' => 'Admin12345']);
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->assertTrue(Hash::check('Admin12345', $admin->password));

        config(['archiveit.admin_password' => 'Changed123']);
        $this->artisan('archiveit:admin-password')->assertSuccessful();
        $this->assertTrue(Hash::check('Changed123', $admin->fresh()->password));
        config(['archiveit.admin_password' => 'password']);
        $this->artisan('archiveit:admin-password')->assertFailed(); // too weak, refused
    }
}
