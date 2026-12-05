<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_requires_login(): void
    {
        Product::factory()->create(['name' => 'Secret widget']);

        $this->get('/search?q=widget')->assertRedirect('/login');
        $this->getJson('/api/search?q=widget')->assertUnauthorized();
    }

    public function test_signed_in_users_can_search(): void
    {
        Product::factory()->create(['name' => 'Blue widget']);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/search?q=widget')
            ->assertOk()
            ->assertJsonPath('results.0.title', 'Blue widget');
    }

    public function test_employee_search_does_not_return_users(): void
    {
        $employee = User::factory()->create(['name' => 'Searcher']);
        User::factory()->create(['name' => 'Hidden Person']);

        $this->actingAs($employee)->getJson('/api/search?q=Hidden')
            ->assertOk()
            ->assertJsonCount(0, 'results');
    }

    public function test_public_registration_is_gone(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Stranger', 'email' => 'stranger@example.com',
            'password' => 'Password-123!', 'password_confirmation' => 'Password-123!',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'stranger@example.com']);
    }

    public function test_leftover_routes_are_removed(): void
    {
        $this->get('/clear-session')->assertNotFound();

        $user = User::factory()->create();
        $this->actingAs($user)->get('/create-order')->assertNotFound();
        $this->actingAs($user)->post('/store-order')->assertNotFound();
    }

    public function test_employees_cannot_reach_admin_pages(): void
    {
        $employee = User::factory()->create();
        $product = Product::factory()->create();

        foreach (['/users', '/categories', '/products/create', "/products/{$product->id}/edit", '/stock-movements', "/products/{$product->id}/stock"] as $url) {
            $this->actingAs($employee)->get($url)->assertRedirect('/dashboard');
        }

        $this->actingAs($employee)->post("/products/{$product->id}/stock", ['mode' => 'in', 'quantity' => 50])->assertRedirect('/dashboard');
        $this->assertSame($product->quantity, $product->fresh()->quantity);
    }

    public function test_notification_links_cannot_redirect_off_site(): void
    {
        $user = User::factory()->admin()->create();
        $n = \App\Models\Notification::create(['title' => 'x', 'message' => 'x', 'link' => 'https://evil.example/']);

        $this->actingAs($user)->post("/notifications/{$n->id}/read")->assertRedirect('/dashboard');

        foreach (['//evil.example', '/\\evil.example', "/a\nb", 'javascript:alert(1)', "/x\r\nSet-Cookie: a=b"] as $link) {
            $n = \App\Models\Notification::create(['title' => 'x', 'message' => 'x', 'link' => $link]);
            $this->actingAs($user)->post("/notifications/{$n->id}/read")->assertRedirect('/dashboard');
        }

        $n = \App\Models\Notification::create(['title' => 'x', 'message' => 'x', 'link' => '/products?status=low']);
        $this->actingAs($user)->post("/notifications/{$n->id}/read")->assertRedirect('/products?status=low');
    }

    public function test_marking_a_notification_read_needs_post(): void
    {
        $user = User::factory()->admin()->create();
        $n = \App\Models\Notification::create(['title' => 'x', 'message' => 'x', 'link' => '/dashboard']);

        $this->actingAs($user)->get("/notifications/{$n->id}/read")->assertStatus(405);
        $this->assertFalse((bool) $n->fresh()->is_read);
    }

    public function test_the_activity_feed_is_for_admins_only(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->post('/notifications/mark-all-read')->assertRedirect('/dashboard');
    }
}
