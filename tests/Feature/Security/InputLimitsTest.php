<?php

namespace Tests\Feature\Security;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** S12: prices and stock stay within what the columns can hold. */
class InputLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_cannot_exceed_the_decimal_column(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::create(['name' => 'Cables', 'slug' => 'cables']);

        $this->actingAs($admin)->post(route('products.store'), [
            'name' => 'Huge', 'price' => 99999999, 'quantity' => 1, 'min_stock' => 1, 'category_id' => $category->id,
        ])->assertSessionHasErrors('price');

        $this->actingAs($admin)->post(route('products.store'), [
            'name' => 'Max', 'price' => 999999.99, 'quantity' => 1, 'min_stock' => 1, 'category_id' => $category->id,
        ])->assertSessionHasNoErrors();
    }

    public function test_restock_cannot_push_stock_past_the_ceiling(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::create(['name' => 'Cables', 'slug' => 'cables']);
        $product = Product::create(['name' => 'USB', 'price' => 1, 'quantity' => Product::MAX_QUANTITY - 5, 'min_stock' => 1, 'category_id' => $category->id]);

        $this->actingAs($admin)->from(route('stock.create', $product))
            ->post(route('stock.store', $product), ['mode' => 'in', 'quantity' => 10])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(Product::MAX_QUANTITY - 5, $product->fresh()->quantity);

        $this->actingAs($admin)->post(route('stock.store', $product), ['mode' => 'in', 'quantity' => 5])
            ->assertSessionHasNoErrors();
        $this->assertSame(Product::MAX_QUANTITY, $product->fresh()->quantity);
    }
}
