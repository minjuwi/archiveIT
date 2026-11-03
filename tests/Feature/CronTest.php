<?php

namespace Tests\Feature;

use App\Notifications\SearchAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CronTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_alert_url_is_hidden_without_the_right_secret(): void
    {
        config(['archiveit.cron_secret' => null]);
        $this->postJson('/cron/search-alerts')->assertNotFound(); // switched off when no secret is set

        config(['archiveit.cron_secret' => 'right-secret']);
        $this->postJson('/cron/search-alerts')->assertNotFound();
        $this->withToken('wrong-secret')->postJson('/cron/search-alerts')->assertNotFound();
        $this->get('/cron/search-alerts?token=right-secret')->assertStatus(405); // only POST with the header works
    }

    public function test_the_alert_url_sends_the_daily_emails(): void
    {
        Notification::fake();
        config(['archiveit.cron_secret' => 'right-secret']);
        $u = $this->user();
        $u->savedSearches()->create(['name' => 'attendance', 'params' => ['q' => 'attendance'], 'alerts' => true, 'last_checked_at' => now()->subDay()]);
        $this->paper(['published_at' => now()]);

        $this->withToken('right-secret')->postJson('/cron/search-alerts')
            ->assertOk()->assertJson(['ok' => true]);
        Notification::assertSentTo($u, SearchAlert::class);
    }
}
