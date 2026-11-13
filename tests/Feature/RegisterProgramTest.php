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
            'name' => 'Ana Santos', 'email' => 'ana@example.com', 'department' => $program,
            'password' => 'Strong123', 'password_confirmation' => 'Strong123', 'privacy' => '1',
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

    public function test_no_student_id_number_is_asked_for(): void
    {
        $this->get('/register')->assertOk()->assertDontSee('Student ID')->assertDontSee('name="id_number"', false);
        foreach (['/login', '/admin/login'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('Student ID')
                ->assertSee('<label for="login">Email</label>', false)->assertSee('<input id="login" type="email"', false);
        }
        $this->register('Bachelor of Science in Information Technology')->assertRedirect();
        $this->assertNull(User::where('email', 'ana@example.com')->value('id_number'));
    }

    public function test_signing_in_with_an_old_id_number_asks_for_the_email(): void
    {
        $this->user('student', ['email' => 'old@example.com', 'id_number' => '2023-0042', 'password' => 'Strong123']);
        $this->post('/login', ['login' => '2023-0042', 'password' => 'Strong123'])
            ->assertSessionHasErrors(['login' => 'Sign in with your email address.']);
        $this->assertGuest();
        $this->post('/login', ['login' => 'Old@Example.com', 'password' => 'Strong123'])->assertRedirect('http://localhost');
        $this->assertAuthenticated();
    }

    public function test_a_program_added_by_an_admin_appears_in_the_dropdown(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/programs', ['name' => 'Bachelor of Secondary Education']);
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/register')->assertSee('<option value="Bachelor of Secondary Education"', false);
    }
}
