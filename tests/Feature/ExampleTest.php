<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_root_route_redirects_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    public function test_the_root_route_redirects_authenticated_users_to_dashboard(): void
    {
        $this->actingAs(\App\Models\User::factory()->make())
            ->get('/')
            ->assertRedirect('/dashboard');
    }
}
