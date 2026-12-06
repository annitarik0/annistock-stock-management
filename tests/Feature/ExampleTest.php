<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The landing page at "/" is for guests; signed-in users go to their dashboard. */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_the_landing_page(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertSee('Know what', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('property="og:image"', false)
            ->assertDontSee('register', false);
    }

    public function test_signed_in_users_go_to_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }
}
