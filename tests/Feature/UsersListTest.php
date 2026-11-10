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
}
