<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Admin > Programs > Edit: librarians and admins can rename a program (a typo, or a new official name). Its papers stay
 * in it, students who chose it get the new name, and the program's web address stays the same, so links and saved
 * searches keep working.
 */
class ProgramRenameTest extends TestCase
{
    use RefreshDatabase;

    private const TYPO = 'Bachelor of Science in Informaton Technology';
    private const FIXED = 'Bachelor of Science in Information Technology';

    private function program(string $name = self::TYPO): Program
    {
        return Program::create(['name' => $name, 'slug' => Str::slug($name)]);
    }

    private function rename(Program $program, string $to)
    {
        return $this->from('/admin/programs')->put(route('admin.programs.update', $program), ['new_name' => $to]);
    }

    public function test_a_librarian_can_fix_a_program_name_and_everything_follows(): void
    {
        $program = $this->program();
        $paper = $this->paper();
        $paper->forceFill(['program_id' => $program->id])->save();
        $student = $this->user('student', ['department' => self::TYPO]);
        $other = $this->user('student', ['department' => 'Bachelor of Elementary Education']);

        $this->actingAs($this->user('librarian'));
        $this->rename($program, '  ' . self::FIXED . '  ')
            ->assertRedirect('/admin/programs')->assertSessionHas('status', 'Program renamed.');

        $program->refresh();
        $this->assertSame(self::FIXED, $program->name);
        $this->assertSame(Str::slug(self::TYPO), $program->slug);              // the address stays the same
        $this->assertSame($program->id, $paper->fresh()->program_id);           // its papers stay in it
        $this->assertSame(self::FIXED, $student->fresh()->department);         // students who chose it follow
        $this->assertSame('Bachelor of Elementary Education', $other->fresh()->department);
        $this->assertDatabaseHas('audit_logs', ['action' => 'program.renamed', 'summary' => self::TYPO . ' → ' . self::FIXED]);

        // The public "By program" page, at the same address, shows the new name.
        $this->get(route('browse.program', $program->slug))->assertOk()->assertSee(self::FIXED);
    }

    public function test_an_admin_can_rename_a_program_too(): void
    {
        $program = $this->program();

        $this->actingAs($this->user('admin'));
        $this->rename($program, self::FIXED)->assertSessionHas('status', 'Program renamed.');

        $this->assertSame(self::FIXED, $program->fresh()->name);
    }

    public function test_the_name_cannot_be_empty_or_taken_by_another_program(): void
    {
        $program = $this->program();
        $this->program('Bachelor of Elementary Education');
        $bag = "edit-program-{$program->id}";
        $this->actingAs($this->user('librarian'));

        $this->rename($program, '   ')->assertSessionHasErrorsIn($bag, ['new_name' => 'Enter a program name.']);
        $this->rename($program, 'bachelor of elementary education')
            ->assertSessionHasErrorsIn($bag, ['new_name' => 'That program is already listed.']);
        $this->assertSame(self::TYPO, $program->fresh()->name);

        // Its own name in other capitals is fine: that is how a capitalization mistake gets fixed.
        $this->rename($program, Str::upper(self::TYPO))->assertSessionHas('status', 'Program renamed.');
    }

    public function test_the_programs_page_has_an_edit_pop_up_for_each_program(): void
    {
        $program = $this->program();

        $html = $this->actingAs($this->user('librarian'))->get('/admin/programs')->assertOk()->getContent();

        $this->assertStringContainsString('data-open="edit-program-' . $program->id . '">Edit</button>', $html);
        $this->assertStringContainsString('<dialog id="edit-program-' . $program->id . '" class="confirm-box"', $html);
        $this->assertStringContainsString('name="new_name" value="' . self::TYPO . '"', $html);
        $this->assertStringContainsString('>Save name</button>', $html);
    }

    public function test_a_rejected_name_reopens_the_pop_up_and_leaves_the_add_box_alone(): void
    {
        $program = $this->program();
        $this->program('Bachelor of Elementary Education');
        $this->actingAs($this->user('librarian'));
        $this->rename($program, 'Bachelor of Elementary Education');

        $html = $this->get('/admin/programs')->assertSee('That program is already listed.')->getContent();

        $this->assertMatchesRegularExpression('/<dialog id="edit-program-' . $program->id . '"[^>]*data-open-now/', $html);
        $this->assertStringContainsString('name="new_name" value="Bachelor of Elementary Education"', $html); // what they typed
        $this->assertStringContainsString('<input id="name" name="name" value=""', $html);                  // the Add box stays empty
    }

    public function test_students_cannot_rename_programs(): void
    {
        $program = $this->program();

        $this->actingAs($this->user('student'))->put(route('admin.programs.update', $program), ['new_name' => self::FIXED])
            ->assertForbidden();
        $this->assertSame(self::TYPO, $program->fresh()->name);
    }
}
