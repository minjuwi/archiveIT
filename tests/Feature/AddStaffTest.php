<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Admin > Users > Add staff: a new librarian or admin account with a temporary password shown once. The admin
 * confirms with their own password first. Roles of existing accounts still can't be changed on the website.
 * (The test admin's password is the factory's "password".)
 */
class AddStaffTest extends TestCase
{
    use RefreshDatabase;

    private function add(array $data)
    {
        return $this->post('/admin/users', $data + ['current_password' => 'password']);
    }

    public function test_the_users_page_offers_add_staff_with_a_role_choice_and_a_password_check(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/users')->assertOk()
            ->assertSee('+ Add staff')
            ->assertSee('action="http://localhost/admin/users"', false)
            ->assertSee('<input id="new-email" type="email" name="email"', false)
            ->assertSee('name="role" value="librarian"', false)
            ->assertSee('name="role" value="admin"', false)
            ->assertSee('type="password" name="current_password"', false);
    }

    public function test_an_admin_adds_a_librarian_who_must_choose_a_password_at_first_sign_in(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->add(['name' => 'Maria Cruz', 'email' => '  Maria.Cruz@Example.com ', 'role' => 'librarian'])
            ->assertRedirect('http://localhost/admin/users')->assertSessionHas('status', 'Librarian account created for Maria Cruz.');

        $maria = User::where('email', 'maria.cruz@example.com')->firstOrFail();
        $this->assertSame(['librarian', 'Maria Cruz', true], [$maria->role, $maria->name, $maria->must_change_password]);
        $this->assertSame('Librarian account created for maria.cruz@example.com', AuditLog::where(['action' => 'user.created', 'subject_id' => $maria->id])->value('summary'));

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

    public function test_an_admin_adds_another_admin(): void
    {
        $this->actingAs($this->user('admin'))->add(['name' => 'Jose Rizal', 'email' => 'jose@example.com', 'role' => 'admin'])
            ->assertRedirect('http://localhost/admin/users')->assertSessionHas('status', 'Admin account created for Jose Rizal.');

        $jose = User::where('email', 'jose@example.com')->firstOrFail();
        $this->assertSame(['admin', true], [$jose->role, $jose->must_change_password]);
        $this->assertTrue(Hash::check(session('temporary_password')['password'], $jose->password));
        $this->assertSame('Admin account created for jose@example.com', AuditLog::where(['action' => 'user.created', 'subject_id' => $jose->id])->value('summary'));
    }

    public function test_no_account_is_made_without_the_admins_own_password(): void
    {
        $admin = $this->user('admin');
        foreach (['', 'not-my-password'] as $password) {
            $this->actingAs($admin)->add(['name' => 'Jose Rizal', 'email' => 'jose@example.com', 'role' => 'admin', 'current_password' => $password])
                ->assertSessionHasErrors('current_password');
        }
        $this->assertFalse(User::where('email', 'jose@example.com')->exists());
    }

    public function test_the_role_must_be_librarian_or_admin(): void
    {
        $admin = $this->user('admin');
        foreach (['student', ''] as $role) {
            $this->actingAs($admin)->add(['name' => 'Jose Rizal', 'email' => 'jose@example.com', 'role' => $role])->assertSessionHasErrors('role');
        }
        $this->assertFalse(User::where('email', 'jose@example.com')->exists());
    }

    public function test_an_email_that_already_has_an_account_is_refused(): void
    {
        $ana = $this->user('student', ['email' => 'ana@example.com']);

        $this->actingAs($this->user('admin'))->add(['name' => 'Ana Santos', 'email' => 'ana@example.com', 'role' => 'admin'])
            ->assertSessionHasErrors('email');

        $this->assertSame('student', $ana->fresh()->role); // an existing account never changes role here
        $this->assertSame(1, User::where('email', 'ana@example.com')->count());
    }

    public function test_only_admins_can_add_staff(): void
    {
        $this->actingAs($this->user('librarian'))->add(['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin'])->assertForbidden();
        $this->actingAs($this->user('student'))->add(['name' => 'Y', 'email' => 'y@example.com', 'role' => 'librarian'])->assertForbidden();
        $this->assertFalse(User::whereIn('email', ['x@example.com', 'y@example.com'])->exists());
    }

    public function test_guessing_the_password_is_slowed_down(): void
    {
        $admin = $this->user('admin');
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($admin)->add(['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin', 'current_password' => "guess-{$i}"]);
        }

        // An 11th try within the minute is refused, even with the right password.
        $this->actingAs($admin)->add(['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin'])->assertStatus(429);
        $this->assertFalse(User::where('email', 'x@example.com')->exists());
    }
}
