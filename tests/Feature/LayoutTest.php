<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_campus_logo_shows_only_when_its_file_exists(): void
    {
        config(['archiveit.campus_logo' => 'images/no-such-logo.png']);
        $this->get('/')->assertOk()->assertDontSee('class="campus-logo"', false);

        config(['archiveit.campus_logo' => 'images/archiveit-logo-cropped.png']); // any image that is in the project
        $this->get('/')->assertOk()
            ->assertSee('class="campus-logo"', false)
            ->assertSee('images/archiveit-logo-cropped.png', false)
            ->assertSee('alt="' . e(config('archiveit.campus')) . '"', false);
    }

    public function test_every_page_uses_the_campus_logo_as_its_tab_icon(): void
    {
        $admin = $this->user('admin');
        foreach ([[null, '/'], [null, '/login'], [$admin, '/admin/dashboard']] as [$who, $url]) {
            $this->app['auth']->forgetGuards();
            $page = ($who ? $this->actingAs($who) : $this)->get($url)->assertOk();
            foreach (['favicon.ico', 'images/icons/icon-32.png', 'images/icons/icon-192.png', 'images/icons/apple-touch-icon.png'] as $icon) {
                $page->assertSee($icon, false);
                $this->assertGreaterThan(0, filesize(public_path($icon)), "{$icon} is empty");
            }
            $page->assertDontSee('data:image/svg+xml', false); // the old letter-A icon is gone
        }
        $this->assertSame("\x00\x00\x01\x00", substr(file_get_contents(public_path('favicon.ico')), 0, 4)); // a real .ico file
    }

    public function test_the_home_page_does_not_rank_authors(): void
    {
        // Each student writes one thesis or capstone project, so "authors with the most papers" means nothing.
        $this->paper(['title' => 'First Paper By The Same Authors']);
        $this->paper(['title' => 'Second Paper By The Same Authors']);
        $this->get('/')->assertOk()->assertDontSee('Authors with the most papers')->assertDontSee('2 papers');
        $this->get(route('browse.authors'))->assertOk()->assertSee('Dela Cruz, Juan'); // the A-Z list of authors stays
    }

    public function test_the_real_campus_logo_is_found_automatically(): void
    {
        $file = collect(['svg', 'png', 'webp', 'jpg'])->map(fn ($e) => "images/campus-logo.{$e}")->first(fn ($p) => is_file(public_path($p)));
        if (! $file) {
            $this->markTestSkipped('No public/images/campus-logo.* in this checkout.');
        }
        $this->get('/')->assertOk()->assertSee($file, false);
    }
}
