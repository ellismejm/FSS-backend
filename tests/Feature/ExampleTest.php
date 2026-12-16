<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_redirects_first_time_visitors_to_setup(): void
    {
        $this->get('/')->assertRedirect('/setup');
    }

    public function test_the_homepage_redirects_existing_users_to_public_landing_page(): void
    {
        \App\Models\User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.test',
            'password' => 'a-strong-password',
            'role' => \App\Models\User::ROLE_PERMANENT,
        ]);

        $this->get('/')->assertRedirect('/home');
        $this->get('/home')->assertOk()->assertSee('Better field coordination starts here.')->assertSee('authorized system administrators');
    }
}
