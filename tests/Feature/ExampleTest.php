<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_the_client_login_page_loads(): void
    {
        $this->get('/login')->assertOk()->assertSee('Client sign in');
    }

    public function test_the_falcon_staff_login_page_loads(): void
    {
        $this->get('/falcon/login')->assertOk()->assertSee('Falcon staff sign in');
    }
}
