<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The role label at the top of every page (Student, Librarian or Admin) for signed-in accounts. */
class RoleLabelTest extends TestCase
{
    use RefreshDatabase;

    private const LABELS = ['student' => 'Student', 'librarian' => 'Librarian', 'admin' => 'Admin'];

    private function assertLabel(string $html, string $role): void
    {
        $this->assertMatchesRegularExpression('#<span class="role-badge role-' . $role . '"[^>]*>' . self::LABELS[$role] . '</span>#', $html);
        foreach (array_diff_key(self::LABELS, [$role => true]) as $other => $label) {
            $this->assertStringNotContainsString("role-{$other}", $html); // never someone else's label
        }
    }

    public function test_each_role_sees_its_own_label_on_the_site_with_their_name_on_hover(): void
    {
        foreach (array_keys(self::LABELS) as $role) {
            $user = $this->user($role, ['name' => 'Maria Cruz', 'email' => "{$role}@example.com"]);
            $html = $this->actingAs($user)->get('/')->assertOk()->getContent();

            $this->assertLabel($html, $role);
            $this->assertStringContainsString("title=\"Signed in as Maria Cruz ({$role}@example.com)\"", $html);
        }
    }

    public function test_librarians_and_admins_see_their_name_and_label_in_the_admin_panel(): void
    {
        foreach (['librarian', 'admin'] as $role) {
            $user = $this->user($role, ['name' => "Staff {$role}"]);
            $html = $this->actingAs($user)->get('/admin/dashboard')->assertOk()->getContent();

            $this->assertLabel($html, $role);
            $this->assertStringContainsString("<span class=\"admin-who\">Staff {$role}</span>", $html);
        }
    }

    public function test_visitors_see_no_label(): void
    {
        foreach (['/', '/login', '/browse/all/papers'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('role-badge', false);
        }
    }
}
