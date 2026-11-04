<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegisterProgramTest extends TestCase
{
    use RefreshDatabase;

    private const PROGRAMS = [
        'Bachelor of Elementary Education',
        'Bachelor of Science in Business Administration',
        'Bachelor of Science in Hospitality Management',
        'Bachelor of Science in Information Technology',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (self::PROGRAMS as $name) {
            Program::create(['name' => $name, 'slug' => Str::slug($name)]);
        }
    }

    private function register(string $program)
    {
        return $this->post('/register', [
            'name' => 'Ana Santos', 'email' => 'ana@example.com', 'id_number' => '2025-0001', 'department' => $program,
            'password' => 'Strong123', 'password_confirmation' => 'Strong123',
        ]);
    }

    public function test_the_form_shows_the_campus_programs_in_a_dropdown(): void
    {
        $page = $this->get('/register')->assertOk()
            ->assertSee('<select id="department" name="department" required>', false)
            ->assertSee('Choose your program');
        foreach (self::PROGRAMS as $name) {
            $page->assertSee('<option value="' . $name . '"', false);
        }
        $this->assertSame(4, substr_count($page->getContent(), '<option value="Bachelor'));
    }

    public function test_a_listed_program_is_saved_on_the_account(): void
    {
        $this->register('Bachelor of Science in Information Technology')->assertRedirect();
        $this->assertSame('Bachelor of Science in Information Technology', User::where('email', 'ana@example.com')->value('department'));
    }

    public function test_anything_not_in_the_list_is_refused(): void
    {
        $this->register('Bachelor of Science in Witchcraft')->assertSessionHasErrors(['department' => 'Choose your program from the list.']);
        $this->register('')->assertSessionHasErrors(['department' => 'Choose your program.']);
        $this->assertFalse(User::where('email', 'ana@example.com')->exists());
    }

    public function test_a_program_added_by_an_admin_appears_in_the_dropdown(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/programs', ['name' => 'Bachelor of Secondary Education']);
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/register')->assertSee('<option value="Bachelor of Secondary Education"', false);
    }
}
