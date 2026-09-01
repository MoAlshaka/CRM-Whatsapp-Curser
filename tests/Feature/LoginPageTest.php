<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_arabic_login_page_renders(): void
    {
        $response = $this->get('/ar/login');

        $response->assertOk();
        $response->assertSee('WhatsApp CRM', false);
    }

    public function test_english_login_page_renders(): void
    {
        $response = $this->get('/en/login');

        $response->assertOk();
        $response->assertSee('Welcome back', false);
    }

    public function test_root_redirects_to_localized_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/ar/login');
    }
}
