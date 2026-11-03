<?php

namespace Tests\Feature;

use App\Models\Keyword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaperNamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_names_are_trimmed_and_digits_are_kept(): void
    {
        $p = $this->paper([], "  Dela Cruz, Juan  \r\n\tSantos, Maria 2 \n\n", "iot ,  sensors , phase 1,web 2.0, IoT,\u{00A0}data  mining");

        $this->assertSame(['Dela Cruz, Juan', 'Santos, Maria 2'], $p->authors->pluck('name')->all());
        // "IoT" is the same keyword as "iot" and keeps iot's place; the no-break and double spaces are tidied.
        $this->assertSame(['iot', 'sensors', 'phase 1', 'web 2.0', 'data mining'], $p->keywords->pluck('name')->all());
        $this->assertSame(0, Keyword::all()->filter(fn ($k) => $k->name !== trim($k->name))->count());
    }

    public function test_the_same_name_typed_with_extra_spaces_is_not_a_new_entry(): void
    {
        $this->paper([], 'Lim, Ken', 'machine learning');
        $this->paper(['title' => 'Another Paper Title'], ' Lim, Ken ', '  machine learning  ');

        $this->assertSame(1, \App\Models\Author::count());
        $this->assertSame(['machine learning'], Keyword::pluck('name')->all());
    }
}
