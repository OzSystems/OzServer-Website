<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The homepage's opening: there with its script, on the homepage only, and with what it draws and lands on in the page. */
class HomeIntroTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.ozserver_api.url' => 'https://api.example.test']);
        Http::fake(['*' => Http::response([])]);
    }

    public function test_the_homepage_has_the_opening(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('js/home-intro.js?v='.filemtime(public_path('js/home-intro.js')), false)
            ->assertSee('prefers-reduced-motion: reduce', false)
            ->assertSee('ozserver_intro', false)
            ->assertSee('fonts/terminus-intro.ttf?v='.filemtime(public_path('fonts/terminus-intro.ttf')), false)
            ->assertSeeInOrder(['data-region="australia"', 'class="graticule"', 'class="land"', 'class="sector"', 'class="brand"', 'class="hero-mark"'], false);
    }

    public function test_other_pages_do_not(): void
    {
        $this->get('/how-to')->assertOk()->assertDontSee('home-intro.js', false);
    }
}
