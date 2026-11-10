<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Admin > Users > Add librarian: a new librarian account with a temporary password shown once. */
class AddLibrarianTest extends TestCase
{
    use RefreshDatabase;

    private function add(array $data)
    {
        return $this->post('/admin/users', $data);
    }

    public function test_an_admin_adds_a_librarian_who_must_choose_a_password_at_first_sign_in(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertSee('action="http://localhost/admin/users"', false)
            ->assertSee('<input id="new-email" type="email" name="email"', false);

        $this->actingAs($admin)->add(['name' => 'Maria Cruz', 'email' => '  Maria.Cruz@Example.com '])
            ->assertRedirect('http://localhost/admin/users');

        $maria = User::where('email', 'maria.cruz@example.com')->firstOrFail();
        $this->assertSame('librarian', $maria->role);
        $this->assertSame('Maria Cruz', $maria->name);
        $this->assertTrue($maria->must_change_password);
        $this->assertTrue(AuditLog::where(['action' => 'user.created', 'subject_id' => $maria->id])->exists());

        // The temporary password is shown once on the Users page...
        $temporary = session('temporary_password');
        $this->assertSame('maria.cruz@example.com', $temporary['email']);
        $this->actingAs($admin)->get('/admin/users')->assertSee($temporary['password']);

        // ...and it signs Maria in, straight to choosing her own password.
        $this->post('/logout');
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post('/admin/login', ['login' => 'maria.cruz@example.com', 'password' => $temporary['password']])
            ->assertRedirect('http://localhost/account/password');
    }

    public function test_an_email_that_already_has_an_account_is_refused(): void
    {
        $ana = $this->user('student', ['email' => 'ana@example.com']);

        $this->actingAs($this->user('admin'))->add(['name' => 'Ana Santos', 'email' => 'ana@example.com'])
            ->assertSessionHasErrors('email');

        $this->assertSame('student', $ana->fresh()->role); // an existing account never changes role here
        $this->assertSame(1, User::where('email', 'ana@example.com')->count());
    }

    public function test_only_admins_can_add_librarians(): void
    {
        $this->actingAs($this->user('librarian'))->add(['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->actingAs($this->user('student'))->add(['name' => 'Y', 'email' => 'y@example.com'])->assertForbidden();
        $this->assertFalse(User::whereIn('email', ['x@example.com', 'y@example.com'])->exists());
    }
}
