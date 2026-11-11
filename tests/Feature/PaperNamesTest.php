<?php

namespace Tests\Feature;

use App\Models\Author;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Author names as staff type them (one per line). Keywords are no longer typed: see AutomaticKeywordsTest. */
class PaperNamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_names_are_trimmed_and_digits_are_kept(): void
    {
        $p = $this->paper([], "  Dela Cruz, Juan  \r\n\tSantos,\u{00A0}Maria  2 \n\n");

        // The no-break and double spaces are tidied; the digit stays.
        $this->assertSame(['Dela Cruz, Juan', 'Santos, Maria 2'], $p->authors->pluck('name')->all());
        $this->assertSame(0, Author::all()->filter(fn ($a) => $a->name !== trim($a->name))->count());
    }

    public function test_the_same_name_typed_with_extra_spaces_is_not_a_new_entry(): void
    {
        $this->paper([], 'Lim, Ken');
        $this->paper(['title' => 'Another Paper Title'], ' Lim, Ken ');

        $this->assertSame(1, Author::count());
    }
}
