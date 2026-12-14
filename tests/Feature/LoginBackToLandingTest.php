<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginBackToLandingTest extends TestCase
{
    use RefreshDatabase;

    // Shows the landing link with its updated sign-in label.
    public function test_login_page_offers_a_link_back_to_the_landing_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Back to Landing')
            ->assertSee(route('home'), false);
    }

    // Checks that the outline back link stays an anchor and the login form still posts.
    public function test_the_back_link_leaves_the_login_form_and_keeps_it_usable(): void
    {
        $response = $this->get(route('login'));
        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="'.preg_quote(route('home'), '/').'"[^>]*>\s*<i[^>]*ico-arrow-forward[^>]*><\/i>\s*Back to Landing\s*<\/a>/i',
            $html,
            'Expected a standalone home anchor with the back arrow icon.'
        );
        $this->assertDoesNotMatchRegularExpression('/Back to Landing\s*<\/button>/', $html);
        $this->assertStringContainsString('action="'.route('login').'"', $html);
    }

    public function test_landing_page_is_reachable_without_authentication()
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Kid', false);
    }

    public function test_login_page_does_not_leak_an_output_buffer()
    {
        $before = ob_get_level();
        $this->get(route('login'))->assertOk();
        $this->assertSame(
            $before,
            ob_get_level(),
            'The login view opened an output buffer it never closed.'
        );
    }
}
