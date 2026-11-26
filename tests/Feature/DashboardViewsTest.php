<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin Dashboard has no "Page views, all time" or "PDF opens, all time" box and no "Page views, last 30 days"
 * chart. The "Most viewed papers" list stays, with each paper's views and downloads.
 */
class DashboardViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_keeps_most_viewed_papers_but_has_no_page_view_chart_or_all_time_boxes(): void
    {
        $paper = $this->paper();
        $paper->forceFill(['views' => 41, 'downloads' => 17])->save();

        $html = $this->actingAs($this->user('admin'))->get('/admin/dashboard')->assertOk()->getContent();

        foreach (['Page views, all time', 'Page views, last 30 days', 'PDF opens, all time'] as $gone) {
            $this->assertStringNotContainsString($gone, $html);
        }
        $this->assertStringContainsString('Most viewed papers', $html);
        $this->assertStringContainsString('41 views · 17 downloads', $html);
        foreach (['Published papers', 'Drafts (not public yet)', 'Need attention', 'Published papers by program', 'Published papers by year'] as $kept) {
            $this->assertStringContainsString($kept, $html);
        }
        $this->assertStringNotContainsString('Top keywords', $html); // removed from the dashboard
    }
}
