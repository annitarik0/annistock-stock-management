<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every page renders for the roles that may see it. */
class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['quantity' => 5, 'min_stock' => 10]);
        $order = app(StockService::class)->placeOrder($admin, [$product->id => 2], 'Front desk');
        Notification::log('Test', 'Something happened');

        foreach ([
            '/dashboard', '/products', '/products?stock=low', "/products/{$product->id}", '/products/create', "/products/{$product->id}/edit",
            "/products/{$product->id}/stock", '/stock-movements', '/orders', '/orders?status=pending', "/orders/{$order->id}", '/orders/create',
            '/categories', '/categories/create', "/categories/{$product->category_id}", "/categories/{$product->category_id}/edit",
            '/users', '/users/create', "/users/{$admin->id}", "/users/{$admin->id}/edit", '/profile', '/search?q=Front',
        ] as $url) {
            $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])->get($url)->assertOk();
        }
    }

    public function test_employee_pages_render_without_admin_controls(): void
    {
        $employee = User::factory()->create();
        $product = Product::factory()->create();
        $order = app(StockService::class)->placeOrder($employee, [$product->id => 1]);

        foreach (['/dashboard', '/products', "/products/{$product->id}", '/orders', "/orders/{$order->id}", '/orders/create', '/profile', '/search?q=a'] as $url) {
            $this->actingAs($employee)->get($url)->assertOk()->assertDontSee('Administration');
        }

        $this->actingAs($employee)->get("/orders/{$order->id}")->assertSee('Cancel order')->assertDontSee('Mark completed');
    }

    public function test_completed_order_pdf_downloads(): void
    {
        $admin = User::factory()->admin()->create();
        $order = app(StockService::class)->placeOrder($admin, [Product::factory()->create()->id => 1]);
        $order->update(['status' => 'completed']);

        $this->actingAs($admin)->get("/orders/{$order->id}/purchase-order")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_guest_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back')->assertDontSee('Register');
        $this->get('/forgot-password')->assertOk();
    }
}
