<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Two sign-in pages, one per kind of account: /login is for students, /admin/login (Staff sign in) is for librarians
 * and admins. A staff account is turned away from /login with a pointer to Staff sign in, and a student from /admin/login.
 */
class SignInPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_sign_in_on_the_student_page(): void
    {
        foreach (['librarian', 'admin'] as $role) {
            $staff = $this->user($role, ['email' => "{$role}@example.com", 'password' => 'Strong123']);

            $this->from('/login')->post('/login', ['login' => $staff->email, 'password' => 'Strong123'])
                ->assertRedirect('/login')
                ->assertSessionHasErrors(['login' => 'This is a staff account. Use Staff sign in below.']);
            $this->assertGuest();
        }
    }

    public function test_a_wrong_password_does_not_reveal_a_staff_account(): void
    {
        $this->user('admin', ['email' => 'admin@example.com', 'password' => 'Strong123']);

        $this->from('/login')->post('/login', ['login' => 'admin@example.com', 'password' => 'Wrong1234'])
            ->assertSessionHasErrors(['login' => 'These credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_staff_sign_in_on_the_staff_page(): void
    {
        $librarian = $this->user('librarian', ['email' => 'lib@example.com', 'password' => 'Strong123']);

        $this->post('/admin/login', ['login' => 'lib@example.com', 'password' => 'Strong123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($librarian);
    }

    public function test_students_sign_in_on_the_student_page_only(): void
    {
        $student = $this->user('student', ['email' => 'ana@example.com', 'password' => 'Strong123']);

        $this->from('/admin/login')->post('/admin/login', ['login' => 'ana@example.com', 'password' => 'Strong123'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->post('/login', ['login' => 'ana@example.com', 'password' => 'Strong123'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($student);
    }
}
