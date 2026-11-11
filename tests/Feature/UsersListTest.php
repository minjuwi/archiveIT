<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Admin > Users has no "ID number" column: registering no longer asks for one, so it was empty. */
class UsersListTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_users_list_has_no_id_number_column(): void
    {
        // An account from before ID numbers were dropped still has one stored; it stays in the database.
        $this->user('student', ['name' => 'Old Student', 'email' => 'old@example.com', 'id_number' => '2023-0042', 'department' => 'BSIT']);

        $html = $this->actingAs($this->user('admin'))->get('/admin/users')->assertOk()->getContent();

        $this->assertStringContainsString('old@example.com', $html);
        $this->assertStringContainsString('<th>Program</th>', $html);
        $this->assertStringNotContainsString('ID number', $html);
        $this->assertStringNotContainsString('2023-0042', $html);
    }

    public function test_the_note_under_add_staff_is_short_and_plain(): void
    {
        $html = $this->actingAs($this->user('admin'))->get('/admin/users')->assertOk()->getContent();

        $this->assertStringContainsString('Use <strong>Add staff</strong> to add a librarian or admin. Students sign up on their own.', $html);
        // The long version is gone: the server command lives in the README, the role notes in the Add staff form.
        $this->assertStringNotContainsString('archiveit:role', $html);
        $this->assertStringNotContainsString('Students register themselves', $html);
    }
}
