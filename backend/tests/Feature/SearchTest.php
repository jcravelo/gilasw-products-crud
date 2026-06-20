<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([StatusSeeder::class, CategorySeeder::class]);
        Sanctum::actingAs(User::factory()->create()); // app requires login

        Product::factory()->create(['name' => 'Running Shoes', 'sku' => 'RS-001', 'category_id' => 9]);
        Product::factory()->create(['name' => 'Wireless Mouse', 'sku' => 'WM-042', 'category_id' => 1]);
        Product::factory()->create(['name' => 'Coffee Beans', 'sku' => 'CB-010', 'category_id' => 8]);
    }

    public function test_search_by_partial_name(): void
    {
        $res = $this->getJson('/api/v1/products?q=shoes');
        $this->assertSame(1, $res->json('meta.total'));
        $this->assertSame('RS-001', $res->json('data.0.sku'));
    }

    public function test_search_by_exact_sku(): void
    {
        $res = $this->getJson('/api/v1/products?q=WM-042');
        $this->assertSame(1, $res->json('meta.total'));
    }

    public function test_search_by_category_name(): void
    {
        // category 9 = Footwear
        $res = $this->getJson('/api/v1/products?q=Footwear');
        $this->assertSame(1, $res->json('meta.total'));
        $this->assertSame('RS-001', $res->json('data.0.sku'));
    }

    public function test_disabled_products_excluded_by_default(): void
    {
        Product::factory()->disabled()->create(['name' => 'Hidden Gadget', 'sku' => 'HG-001']);

        $this->assertSame(0, $this->getJson('/api/v1/products?q=Hidden')->json('meta.total'));
        $this->assertSame(1, $this->getJson('/api/v1/products?q=Hidden&all=true')->json('meta.total'));
    }

    public function test_injection_query_is_safe_and_returns_nothing(): void
    {
        $payload = urlencode("Robert'); DROP TABLE products;--");

        $this->getJson("/api/v1/products?q={$payload}")->assertOk();
        // Table intact, products still present.
        $this->assertSame(3, Product::count());
    }
}
