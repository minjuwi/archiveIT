<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Advanced search: "Published from year" and "to year" are lists from 2022 to the current year. */
class AdvancedSearchTest extends TestCase
{
    use RefreshDatabase;

    /** The option values of the <select> with this id ("" is "Any year"). */
    private function yearOptions(string $html, string $id): array
    {
        preg_match('/<select id="' . $id . '"[^>]*>(.*?)<\/select>/s', $html, $select);
        preg_match_all('/<option value="(\d*)"/', $select[1] ?? '', $values);

        return $values[1];
    }

    public function test_the_year_lists_run_from_2022_to_this_year(): void
    {
        Carbon::setTestNow('2026-11-11');
        $html = $this->get('/search/advanced')->assertOk()->getContent();

        $this->assertSame(['', '2022', '2023', '2024', '2025', '2026'], $this->yearOptions($html, 'from'));
        $this->assertSame(['', '2022', '2023', '2024', '2025', '2026'], $this->yearOptions($html, 'to'));

        // Next year the lists grow by themselves.
        Carbon::setTestNow('2027-02-01');
        $this->assertSame(['', '2022', '2023', '2024', '2025', '2026', '2027'], $this->yearOptions($this->get('/search/advanced')->getContent(), 'to'));
        Carbon::setTestNow();
    }

    public function test_the_chosen_years_stay_selected(): void
    {
        Carbon::setTestNow('2026-11-11');

        $this->get('/search/advanced?from=2023&to=2025')->assertOk()
            ->assertSee('<option value="2023" selected', false)
            ->assertSee('<option value="2025" selected', false);
        Carbon::setTestNow();
    }
}
