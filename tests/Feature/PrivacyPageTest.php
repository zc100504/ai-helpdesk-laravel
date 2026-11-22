<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\HelpdeskFactory;
use Tests\TestCase;

/**
 * Kebijakan Privasi (/privasi), added 2026-11-22: public (it is the privacy
 * URL on Google's OAuth consent screen, DO12), bilingual, and linked from
 * the pages where people sign in, sign up and land.
 */
class PrivacyPageTest extends TestCase
{
    use HelpdeskFactory, RefreshDatabase;

    public function test_guests_can_read_it_in_indonesian_by_default(): void
    {
        $this->get('/privasi')->assertOk()
            ->assertSee('<title>Kebijakan Privasi | Bantu Desa</title>', false)
            ->assertSee('Data yang kami kumpulkan')
            ->assertSee('UU No. 27 Tahun 2022')
            ->assertSee('Google Gemini versi gratis')
            ->assertSee('ppidpungguljaya@gmail.com');
    }

    public function test_it_follows_the_english_switch(): void
    {
        $this->withSession(['locale' => 'en'])->get(route('privacy'))->assertOk()
            ->assertSee('What we collect')
            ->assertSee('We do not sell your data');
    }

    public function test_signed_in_users_can_read_it_too(): void
    {
        $this->actingAs($this->villager())->get(route('privacy'))->assertOk();
        $this->actingAs($this->admin())->get(route('privacy'))->assertOk();
    }

    public function test_login_register_and_home_link_to_it(): void
    {
        $link = 'href="' . route('privacy') . '"';

        $this->get(route('login'))->assertOk()->assertSee($link, false)->assertDontSee('onclick="return false"', false);
        $this->get(route('register'))->assertOk()->assertSee($link, false)->assertDontSee('onclick="return false"', false);
        $this->get(route('home'))->assertOk()->assertSee($link, false);
    }
}
