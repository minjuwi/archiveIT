<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Roles can't be changed on the website; whoever runs the server uses `php artisan archiveit:role`. */
class UserRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_users_page_shows_each_role_as_a_label_without_a_dropdown(): void
    {
        $admin = $this->user('admin', ['name' => 'Site Admin']);
        $this->user('librarian', ['name' => 'Maria Cruz']);
        $this->user('student', ['name' => 'Ana Santos']);

        $html = $this->actingAs($admin)->get('/admin/users')->assertOk()->getContent();

        $this->assertStringNotContainsString('aria-label="Role for', $html); // no dropdown on anyone's row
        foreach (['student' => 'Student', 'librarian' => 'Librarian', 'admin' => 'Admin'] as $role => $label) {
            $this->assertMatchesRegularExpression('#<span class="role-badge role-' . $role . '">' . $label . '</span>#', $html);
        }
    }

    public function test_nobody_can_change_a_role_through_the_site_not_even_an_admin(): void
    {
        $admin = $this->user('admin');
        $student = $this->user('student');

        $this->actingAs($admin)->put("/admin/users/{$student->id}", ['role' => 'librarian'])->assertNotFound();
        $this->assertSame('student', $student->fresh()->role);
    }

    public function test_the_server_command_changes_a_role_and_logs_it(): void
    {
        $this->user('admin', ['email' => 'boss@example.com']);
        $ana = $this->user('student', ['email' => 'ana@example.com']);

        $this->artisan('archiveit:role', ['email' => 'Ana@Example.com', 'role' => 'librarian'])
            ->expectsOutputToContain('ana@example.com is now a librarian')
            ->assertSuccessful();

        $this->assertSame('librarian', $ana->fresh()->role);
        $this->assertTrue(AuditLog::where(['action' => 'user.role', 'subject_id' => $ana->id])->exists());
    }

    public function test_the_command_refuses_unknown_people_and_unknown_roles(): void
    {
        $ana = $this->user('student', ['email' => 'ana@example.com']);

        $this->artisan('archiveit:role', ['email' => 'nobody@example.com', 'role' => 'librarian'])->assertFailed();
        $this->artisan('archiveit:role', ['email' => 'ana@example.com', 'role' => 'faculty'])->assertFailed();

        $this->assertSame('student', $ana->fresh()->role);
    }

    public function test_the_command_never_removes_the_last_admin(): void
    {
        $boss = $this->user('admin', ['email' => 'boss@example.com']);

        $this->artisan('archiveit:role', ['email' => 'boss@example.com', 'role' => 'student'])->assertFailed();
        $this->assertSame('admin', $boss->fresh()->role);

        $this->user('admin', ['email' => 'second@example.com']); // with another admin it is allowed
        $this->artisan('archiveit:role', ['email' => 'boss@example.com', 'role' => 'student'])->assertSuccessful();
        $this->assertSame('student', $boss->fresh()->role);
    }
}
