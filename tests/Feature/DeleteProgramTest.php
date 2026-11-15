<?php

namespace Tests\Feature;

use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Admin > Programs > Delete opens a pop-up, like deleting a paper or an account: it says how many papers use the
 * program (they're left without one), and asks for the person's own password. Librarians and admins can both do it.
 */
class DeleteProgramTest extends TestCase
{
    use RefreshDatabase;

    private function program(string $name, int $papers = 0): Program
    {
        $program = Program::create(['name' => $name, 'slug' => Str::slug($name)]);
        foreach (range(1, $papers) as $i) {
            if ($papers) {
                $this->paper(['title' => "{$name} Study Number {$i}"])->forceFill(['program_id' => $program->id])->save();
            }
        }

        return $program;
    }

    public function test_a_program_is_only_deleted_with_your_password(): void
    {
        $program = $this->program('Bachelor of Science in Information Technology');
        $bag = "delete-program-{$program->id}";
        $this->actingAs($this->user('admin', ['password' => 'Strong123']));

        // No password, or the wrong one: nothing is deleted, and the pop-up says why.
        $this->from('/admin/programs')->delete(route('admin.programs.destroy', $program))
            ->assertRedirect('/admin/programs')
            ->assertSessionHasErrorsIn($bag, ['current_password' => 'Enter your own password to confirm it\'s you.']);
        $this->from('/admin/programs')->delete(route('admin.programs.destroy', $program), ['current_password' => 'Wrong1234'])
            ->assertSessionHasErrorsIn($bag, ['current_password' => 'That isn\'t your password.']);
        $this->assertModelExists($program);

        // The right password deletes it, and the audit log records it.
        $this->from('/admin/programs')->delete(route('admin.programs.destroy', $program), ['current_password' => 'Strong123'])
            ->assertRedirect('/admin/programs')->assertSessionHas('status', 'Program deleted.');
        $this->assertModelMissing($program);
        $this->assertDatabaseHas('audit_logs', ['action' => 'program.deleted']);
    }

    public function test_a_librarian_can_delete_a_program_with_their_own_password(): void
    {
        $program = $this->program('Bachelor of Secondary Education');
        $this->actingAs($this->user('librarian', ['password' => 'Strong123']));

        $this->from('/admin/programs')->delete(route('admin.programs.destroy', $program), ['current_password' => 'Wrong1234'])
            ->assertSessionHasErrorsIn("delete-program-{$program->id}", ['current_password' => 'That isn\'t your password.']);
        $this->assertModelExists($program);

        $this->delete(route('admin.programs.destroy', $program), ['current_password' => 'Strong123'])
            ->assertSessionHas('status', 'Program deleted.');
        $this->assertModelMissing($program);
    }

    public function test_the_pop_up_says_how_many_papers_use_the_program(): void
    {
        $two = $this->program('Bachelor of Elementary Education', 2);
        $one = $this->program('Bachelor of Science in Hospitality Management', 1);
        $none = $this->program('Bachelor of Science in Business Administration');

        $html = $this->actingAs($this->user('librarian'))->get('/admin/programs')->assertOk()->getContent();

        foreach ([$two, $one, $none] as $p) {
            $this->assertStringContainsString('data-open="delete-program-' . $p->id . '">Delete</button>', $html);
            $this->assertStringContainsString('<dialog id="delete-program-' . $p->id . '" class="confirm-box"', $html);
        }
        $this->assertStringContainsString('2 papers will be left without a program.', $html);
        $this->assertStringContainsString('1 paper will be left without a program.', $html);
        $this->assertStringContainsString('No papers use this program.', $html);
        $this->assertStringContainsString('>Delete program</button>', $html);
        $this->assertStringContainsString('name="current_password" autocomplete="current-password" required>', $html);
        $this->assertStringNotContainsString("confirm('Delete this program?", $html); // the old OK/Cancel box is gone
        $this->assertStringNotContainsString('@if', $html);
    }

    public function test_after_a_wrong_password_the_pop_up_opens_again_with_the_message(): void
    {
        $program = $this->program('Bachelor of Science in Information Technology');
        $this->actingAs($this->user('admin', ['password' => 'Strong123']))
            ->from('/admin/programs')->delete(route('admin.programs.destroy', $program), ['current_password' => 'Wrong1234']);

        $html = $this->get('/admin/programs')->assertSee("That isn't your password.")->getContent();

        $this->assertMatchesRegularExpression('/<dialog id="delete-program-' . $program->id . '"[^>]*data-open-now/', $html);
    }
}
