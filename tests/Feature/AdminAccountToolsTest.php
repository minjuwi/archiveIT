<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAccountToolsTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(string $email, string $password)
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/login');

        return $this->post('/login', ['login' => $email, 'password' => $password]);
    }

    public function test_admin_resets_a_forgotten_password(): void
    {
        $admin = $this->user('admin');
        $u = $this->user('student', ['email' => 'forgot@example.com', 'password' => 'Lost12345']);

        $this->actingAs($admin)->post("/admin/users/{$u->id}/reset-password")->assertRedirect();
        $temp = session('temporary_password')['password'];
        $this->assertSame(12, strlen($temp));
        $this->actingAs($admin)->get('/admin/users')->assertSee('Must set a new password');
        $this->assertTrue(AuditLog::where('action', 'user.password')->where('subject_id', $u->id)->exists());

        $this->signIn('forgot@example.com', 'Lost12345')->assertSessionHasErrors('login'); // the old password no longer works
        $this->signIn('forgot@example.com', $temp)->assertRedirect('/account/password');
        $this->get('/library')->assertRedirect('/account/password');
        $this->get('/account/password')->assertSee('An admin reset your password');
        $this->put('/account/password', ['current_password' => $temp, 'password' => 'Mine12345', 'password_confirmation' => 'Mine12345']);
        $this->assertFalse($u->fresh()->must_change_password);
        $this->get('/library')->assertOk();
    }

    public function test_only_admins_reset_passwords_and_never_their_own(): void
    {
        $admin = $this->user('admin');
        $u = $this->user('student');
        $this->actingAs($admin)->post("/admin/users/{$admin->id}/reset-password")->assertStatus(422);
        $this->flushSession();
        $this->actingAs($this->user('librarian'))->post("/admin/users/{$u->id}/reset-password")->assertForbidden();
        $this->assertTrue(Hash::check('password', $u->fresh()->password));
    }

    public function test_deactivated_accounts_cannot_sign_in_and_are_signed_out(): void
    {
        $admin = $this->user('admin');
        $u = $this->user('student', ['email' => 'gone@example.com', 'password' => 'Strong123']);

        $this->signIn('gone@example.com', 'Strong123')->assertRedirect('http://localhost');
        $u->forceFill(['deactivated_at' => now()])->save();            // an admin deactivates them meanwhile
        $this->app['auth']->forgetGuards();
        $this->get('/library')->assertRedirect('/login');               // the open session ends
        $this->signIn('gone@example.com', 'Strong123')->assertSessionHasErrors(['login' => 'This account has been deactivated. Contact the library if you think this is a mistake.']);

        $this->flushSession();
        $this->actingAs($admin)->post("/admin/users/{$u->id}/active")->assertRedirect();   // reactivate
        $this->assertNull($u->fresh()->deactivated_at);
        $this->signIn('gone@example.com', 'Strong123')->assertRedirect('http://localhost');
    }

    public function test_admins_cannot_deactivate_themselves(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post("/admin/users/{$admin->id}/active")->assertStatus(422);
        $this->assertNull($admin->fresh()->deactivated_at);
    }

    public function test_settings_page_switches_features(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('papers/a.pdf', '%PDF-1.4 test');
        $p = $this->paper(['pdf_path' => 'papers/a.pdf']);
        $admin = $this->user('admin');
        config(['archiveit.pdf_requires_login' => true]);

        $this->get("/papers/{$p->id}/pdf")->assertRedirect('/login');
        $this->actingAs($admin)->put('/admin/settings', [])->assertRedirect();       // PDFs-need-account unticked
        $this->assertTrue(AuditLog::where('action', 'settings.updated')->exists());

        config(['archiveit.pdf_requires_login' => true]);                            // as if a new request read the .env defaults again
        $this->app['auth']->forgetGuards();
        $this->get("/papers/{$p->id}/pdf")->assertOk();                             // the saved choice wins
        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('Full PDFs need an account');
        $this->flushSession();
        $this->actingAs($this->user('librarian'))->get('/admin/settings')->assertForbidden();
    }

    public function test_student_submissions_cannot_be_switched_on_from_settings(): void
    {
        config(['archiveit.submissions' => false]);
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertDontSee('Student submissions');
        $this->actingAs($admin)->put('/admin/settings', ['submissions' => '1'])->assertRedirect();
        $this->assertFalse(DB::table('settings')->where('key', 'submissions')->exists());

        DB::table('settings')->insert(['key' => 'submissions', 'value' => '1', 'created_at' => now(), 'updated_at' => now()]); // even one saved earlier is ignored
        $this->flushSession();
        $this->actingAs($this->user('student'))->get('/submissions')->assertNotFound();
        $this->actingAs($this->user('student'))->get('/')->assertDontSee('My submissions');
    }

    public function test_backup_downloads_every_table_without_passwords(): void
    {
        $this->paper();
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/backup')->assertOk()->assertSee('papers');

        $res = $this->actingAs($admin)->post('/admin/backup')->assertOk();
        $this->assertStringContainsString('archiveit-backup-', $res->headers->get('Content-Disposition'));
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()) === true);
        $papers = json_decode($zip->getFromName('papers.json'), true);
        $users = json_decode($zip->getFromName('users.json'), true);
        $this->assertSame('Mobile Attendance Monitoring System', $papers[0]['title']);
        $this->assertArrayNotHasKey('password', $users[0]);
        $this->assertArrayNotHasKey('remember_token', $users[0]);
        $this->assertNotFalse($zip->getFromName('README.txt'));
        $zip->close();

        $this->flushSession();
        $this->actingAs($this->user('librarian'))->post('/admin/backup')->assertForbidden();
    }
}
