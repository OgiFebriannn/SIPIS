<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_home_page_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_preview_routes_are_hidden_outside_the_local_environment(): void
    {
        $this->get('/admin')->assertNotFound();
        $this->get('/pengguna')->assertNotFound();
    }
}
