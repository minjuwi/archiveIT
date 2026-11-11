<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The top bar: navigation links, one account menu for signed-in people, a staff button and a Sign in button. */
class TopBarTest extends TestCase
{
    use RefreshDatabase;

    private function dom(string $html): DOMXPath
    {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        return new DOMXPath($doc);
    }

    /** Visible text of each match, spaces tidied. */
    private function texts(DOMXPath $x, string $query): array
    {
        return array_map(fn ($n) => trim(preg_replace('/\s+/u', ' ', $n->textContent)), iterator_to_array($x->query($query)));
    }

    public function test_change_password_and_sign_out_live_in_the_account_menu(): void
    {
        $student = $this->user('student', ['name' => 'Ana Santos', 'email' => 'ana@example.com']);
        $x = $this->dom($this->actingAs($student)->get('/')->getContent());

        // The bar itself: My library first, then Authors, then the Browse papers menu; no account actions.
        $this->assertSame(['My library', 'Authors'], $this->texts($x, '//nav[@id="main-nav"]/a'));
        $this->assertSame(['My library'], $this->texts($x, '//nav[@id="main-nav"]/*[1]'));
        $this->assertSame('browse', $x->query('//nav[@id="main-nav"]/*[3]')->item(0)->getAttribute('id'));

        // One account button with the first name; the person, Change password and Sign out inside it.
        $this->assertSame(['Ana ▾'], $this->texts($x, '//nav[@id="main-nav"]//button[contains(@class, "account-btn")]'));
        $this->assertSame(['Ana Santos ana@example.com'], $this->texts($x, '//*[@id="account-menu"]/p[@class="account-who"]'));
        $this->assertSame(['Change password'], $this->texts($x, '//*[@id="account-menu"]//a[@href="http://localhost/account/password"]'));
        $this->assertSame(['Sign out'], $this->texts($x, '//*[@id="account-menu"]//form[@action="http://localhost/logout"]//button'));
    }

    public function test_staff_get_an_outlined_button_to_the_admin_panel_and_students_do_not(): void
    {
        foreach (['librarian' => 'Manage papers', 'admin' => 'Admin'] as $role => $label) {
            $x = $this->dom($this->actingAs($this->user($role))->get('/')->getContent());
            $buttons = $x->query('//nav[@id="main-nav"]/a[contains(@class, "nav-btn")]');

            $this->assertSame([$label], $this->texts($x, '//nav[@id="main-nav"]/a[contains(@class, "nav-btn")]'));
            $this->assertSame('http://localhost/admin/dashboard', $buttons->item(0)->getAttribute('href'));
        }

        $x = $this->dom($this->actingAs($this->user('student'))->get('/')->getContent());
        $this->assertCount(0, $x->query('//nav[@id="main-nav"]/a[contains(@class, "nav-btn")]'));
    }

    public function test_visitors_get_a_gold_sign_in_button_and_no_account_menu(): void
    {
        $x = $this->dom($this->get('/')->getContent());
        $this->assertSame(['Sign in'], $this->texts($x, '//nav[@id="main-nav"]/a[contains(@class, "nav-btn-gold")]'));
        // No My library for visitors: Authors, then the Browse papers menu, then Sign in.
        $this->assertSame(['Authors'], $this->texts($x, '//nav[@id="main-nav"]/*[1]'));
        $this->assertSame('browse', $x->query('//nav[@id="main-nav"]/*[2]')->item(0)->getAttribute('id'));
        $this->assertCount(0, $x->query('//*[@id="account-menu"]'));

        // Not on the sign-in page itself.
        $x = $this->dom($this->get('/login')->getContent());
        $this->assertCount(0, $x->query('//nav[@id="main-nav"]/a[contains(@class, "nav-btn-gold")]'));
    }

    public function test_the_admin_panel_has_one_account_button_instead_of_two(): void
    {
        $librarian = $this->user('librarian', ['name' => 'Maria Cruz']);
        $x = $this->dom($this->actingAs($librarian)->get('/admin/dashboard')->getContent());

        $this->assertCount(0, $x->query('//div[@class="admin-top-actions"]/a | //div[@class="admin-top-actions"]/form')); // no loose buttons
        $this->assertSame(['Maria Cruz Librarian ▾'], $this->texts($x, '//div[@class="admin-top-actions"]//button[contains(@class, "account-btn")]'));
        $this->assertSame(['Change password'], $this->texts($x, '//*[@id="account-menu"]//a[@href="http://localhost/account/password"]'));
        $this->assertSame(['Sign out'], $this->texts($x, '//*[@id="account-menu"]//form[@action="http://localhost/logout"]//button'));
    }
}
