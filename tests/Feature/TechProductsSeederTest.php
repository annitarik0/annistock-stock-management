<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\TechProductsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TechProductsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_the_catalogue_once_with_images_and_opening_stock(): void
    {
        User::factory()->create(['role' => 'admin']);
        $count = collect(TechProductsSeeder::CATALOG)->flatten(1)->count();

        $this->seed(TechProductsSeeder::class);
        $this->seed(TechProductsSeeder::class);

        $this->assertSame($count, Product::count());
        foreach (Product::all() as $product) {
            $this->assertFileExists(public_path($product->image));
            $this->assertNotNull($product->image_url);
        }
        $this->assertSame(Product::where('quantity', '>', 0)->count(), StockMovement::count());
    }
}
