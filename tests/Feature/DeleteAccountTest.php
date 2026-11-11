<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Admin > Users > Delete, for student accounts only: once the admin confirms with their own password, the student's
 * account and library go for good; papers stay; the Audit log keeps the student's name. Staff accounts can only be
 * deactivated. (The test admin's password is the factory's "password".)
 */
class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    private function deleteAs(User $admin, User $user, ?string $password = 'password')
    {
        return $this->actingAs($admin)->post("/admin/users/{$user->id}/delete", $password === null ? [] : ['current_password' => $password]);
    }

    public function test_the_users_page_offers_delete_only_on_student_rows(): void
    {
        $admin = $this->user('admin');
        $ana = $this->user('student', ['name' => 'Ana Reyes']);
        $maria = $this->user('librarian', ['name' => 'Maria Cruz']);

        $html = $this->actingAs($admin)->get('/admin/users')->assertOk()->getContent();

        $this->assertStringContainsString('action="http://localhost/admin/users/' . $ana->id . '/delete"', $html);
        $this->assertStringContainsString("Delete Ana Reyes's account?", $html);
        $this->assertStringNotContainsString('/admin/users/' . $maria->id . '/delete', $html);
        $this->assertStringNotContainsString('/admin/users/' . $admin->id . '/delete', $html);
    }

    public function test_an_admin_deletes_a_student_and_their_library_but_not_papers(): void
    {
        $admin = $this->user('admin');
        $ana = $this->user('student', ['name' => 'Ana Reyes', 'email' => 'ana@example.com']);
        $paper = $this->paper();
        $this->actingAs($ana)->post("/library/{$paper->id}");                                 // a saved paper
        $this->actingAs($ana)->post('/library/folders', ['name' => 'Chapter 2']);             // a folder
        $this->actingAs($ana)->post('/saved-searches', ['params' => ['q' => 'attendance']]);  // a saved search
        $this->actingAs($ana)->get("/papers/{$paper->id}");                                    // recently viewed
        foreach (['library_items', 'library_folders', 'saved_searches', 'recent_views'] as $table) {
            $this->assertSame(1, DB::table($table)->where('user_id', $ana->id)->count(), "{$table} before");
        }

        $this->deleteAs($admin, $ana)->assertRedirect('http://localhost/admin/users')
            ->assertSessionHas('status', "Ana Reyes's account was deleted.");

        $this->assertNull(User::find($ana->id));
        foreach (['library_items', 'library_folders', 'saved_searches', 'recent_views'] as $table) {
            $this->assertSame(0, DB::table($table)->where('user_id', $ana->id)->count(), "{$table} after");
        }
        $this->assertNotNull($paper->fresh());
        $this->assertSame('Account deleted: Ana Reyes (ana@example.com)', AuditLog::where('action', 'user.deleted')->value('summary'));
    }

    public function test_a_wrong_or_missing_password_deletes_nothing(): void
    {
        $admin = $this->user('admin');
        $ana = $this->user('student');
        foreach (['not-my-password', null] as $password) {
            $this->deleteAs($admin, $ana, $password)->assertSessionHasErrorsIn("delete-{$ana->id}", 'current_password');
        }
        $this->assertNotNull($ana->fresh());
    }

    public function test_librarian_and_admin_accounts_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        foreach ([$this->user('librarian'), $this->user('admin'), $admin] as $staff) {
            $this->deleteAs($admin, $staff)->assertForbidden();
            $this->assertNotNull($staff->fresh());
        }
    }

    public function test_only_admins_can_delete_accounts(): void
    {
        $ana = $this->user('student');
        foreach (['librarian', 'student'] as $role) {
            $this->deleteAs($this->user($role), $ana)->assertForbidden();
        }
        $this->assertNotNull($ana->fresh());
    }

    public function test_guessing_the_password_is_slowed_down(): void
    {
        $admin = $this->user('admin');
        $ana = $this->user('student');
        for ($i = 0; $i < 10; $i++) {
            $this->deleteAs($admin, $ana, "guess-{$i}");
        }

        // An 11th try within the minute is refused, even with the right password.
        $this->deleteAs($admin, $ana)->assertStatus(429);
        $this->assertNotNull($ana->fresh());
    }

    public function test_the_audit_log_keeps_the_name_of_someone_whose_account_was_deleted(): void
    {
        $admin = $this->user('admin', ['name' => 'Head Admin']);
        $ana = $this->user('student', ['name' => 'Ana Reyes']);
        $this->actingAs($ana);
        AuditLog::record('user.password', $ana, 'ana@example.com changed their password');   // written from now on with her name
        DB::table('audit_logs')->insert(['user_id' => $ana->id, 'action' => 'user.password', 'summary' => 'An older entry', 'created_at' => now()]);
        (require database_path('migrations/2026_11_11_000003_add_user_name_to_audit_logs.php'))->up(); // names older entries too

        $this->deleteAs($admin, $ana);

        $html = $this->actingAs($admin)->get('/admin/audit')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, '<td>Ana Reyes</td>'));
        $this->assertStringNotContainsString('<td>System</td>', $html);
    }
}
