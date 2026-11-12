<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The links at the end of each admin table row (Reset password · Deactivate · Delete, Edit, Fix...) sit in a plain table
 * cell with a flex box inside it. A flex table cell stops being a real cell: its bottom line was drawn where its links
 * ended instead of at the bottom of the row, so it didn't line up with the rest of the row.
 */
class AdminTableActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_actions_column_is_a_normal_table_cell_on_every_admin_table(): void
    {
        $admin = $this->user('admin');
        $this->user('student', ['name' => 'Ana Reyes']);
        $this->paper();   // no PDF yet, so the Dashboard's "Need attention" table lists it too
        $this->actingAs($admin)->post('/admin/programs', ['name' => 'BS Information Technology']);

        foreach (['/admin/users', '/admin/papers', '/admin/programs', '/admin/dashboard'] as $page) {
            $html = $this->actingAs($admin)->get($page)->assertOk()->getContent();
            $this->assertStringNotContainsString('<td class="row-actions"', $html, $page);
            $this->assertStringContainsString('<td><div class="row-actions">', $html, $page);
        }
    }
}
