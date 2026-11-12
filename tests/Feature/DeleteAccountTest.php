<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Admin > Users > Delete, for student and librarian accounts: once the admin confirms with their own password, the
 * account and its library go for good; papers stay (including the ones a librarian added); the Audit log keeps the
 * person's name. Admin accounts can only be deactivated. (The test admin's password is the factory's "password".)
 */
class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    private function deleteAs(User $admin, User $user, ?string $password = 'password')
    {
        return $this->actingAs($admin)->post("/admin/users/{$user->id}/delete", $password === null ? [] : ['current_password' => $password]);
    }

    public function test_the_users_page_offers_delete_on_student_and_librarian_rows_but_not_admins(): void
    {
        $admin = $this->user('admin');
        $ana = $this->user('student', ['name' => 'Ana Reyes']);
        $maria = $this->user('librarian', ['name' => 'Maria Cruz']);
        $boss = $this->user('admin', ['name' => 'Other Admin']);

        $html = $this->actingAs($admin)->get('/admin/users')->assertOk()->getContent();

        foreach ([$ana, $maria] as $u) {
            $this->assertStringContainsString('action="http://localhost/admin/users/' . $u->id . '/delete"', $html);
            $this->assertStringContainsString("Delete {$u->name}'s account?", $html);
        }
        // Only the librarian's pop-up says the papers they added stay.
        $this->assertSame(1, substr_count($html, 'The papers they added stay in ArchiveIT.'));
        $this->assertStringNotContainsString('/admin/users/' . $boss->id . '/delete', $html);
        $this->assertStringNotContainsString('/admin/users/' . $admin->id . '/delete', $html);
    }

    public function test_an_admin_deletes_a_librarian_and_the_papers_they_added_stay(): void
    {
        $admin = $this->user('admin', ['name' => 'Head Admin']);
        $maria = $this->user('librarian', ['name' => 'Maria Cruz', 'email' => 'maria@example.com']);
        $paper = $this->paper();
        $paper->forceFill(['submitted_by' => $maria->id])->save();
        $this->actingAs($maria);
        AuditLog::record('paper.published', $paper, 'Published “Mobile Attendance Monitoring System”');  // something she did

        $this->deleteAs($admin, $maria)->assertRedirect('http://localhost/admin/users')
            ->assertSessionHas('status', "Maria Cruz's account was deleted.");

        $this->assertNull(User::find($maria->id));
        $this->assertNotNull($paper->fresh());                 // the paper she added stays
        $this->assertNull($paper->fresh()->submitted_by);
        $this->assertSame('Account deleted: Maria Cruz (maria@example.com)', AuditLog::where('action', 'user.deleted')->value('summary'));
        // What she did still shows her name in the Audit log.
        $this->assertStringContainsString('<td>Maria Cruz</td>', $this->actingAs($admin)->get('/admin/audit')->assertOk()->getContent());
    }

    public function test_an_account_that_old_records_still_point_to_is_kept_with_a_clear_message(): void
    {
        // A review from ArchiveIT's first version (the old "theses" and "reviews" tables) blocks deleting its reviewer.
        $admin = $this->user('admin');
        $maria = $this->user('librarian', ['name' => 'Maria Cruz']);
        $thesisId = DB::table('theses')->insertGetId(['user_id' => $this->user('student')->id, 'title' => 'Old Thesis', 'authors' => 'Reyes, Ana',
            'department' => 'BSIT', 'school_year' => '2023-2024', 'abstract' => 'Old.', 'file_path' => 'old.pdf']);
        DB::table('reviews')->insert(['thesis_id' => $thesisId, 'reviewer_id' => $maria->id, 'decision' => 'approved']);

        $this->deleteAs($admin, $maria)->assertSessionHasErrorsIn("delete-{$maria->id}", 'account');

        $this->assertNotNull($maria->fresh());
        $this->assertSame(0, AuditLog::where('action', 'user.deleted')->count());  // nothing was logged as deleted
        $this->actingAs($admin)->from('/admin/users')->followingRedirects()
            ->post("/admin/users/{$maria->id}/delete", ['current_password' => 'password'])
            ->assertOk()->assertSee("This account is still linked to old records, so it can't be deleted. Deactivate it instead.");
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

    public function test_admin_accounts_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        foreach ([$this->user('admin'), $admin] as $staff) {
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
