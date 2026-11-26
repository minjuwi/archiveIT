<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The main sign-in page links to the staff one (/admin/login), in small text under the form, so staff can find it. */
class StaffSignInLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_main_sign_in_page_links_to_staff_sign_in(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('<a class="auth-staff" href="' . route('admin.login') . '">Staff sign in</a>', false)
            ->assertSee('Create account');
    }

    public function test_the_staff_page_does_not_link_to_itself(): void
    {
        $this->get('/admin/login')->assertOk()->assertDontSee('Staff sign in</a>', false);
    }
}
