<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([StatusSeeder::class, CategorySeeder::class]);
        Sanctum::actingAs(User::factory()->create()); // app requires login
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Widget',
            'sku' => 'TST-001',
            'description' => 'A test widget',
            'category_id' => 1,
            'status_id' => Status::ENABLE,
            'price' => '19.99',
            'stock' => 10,
            'weight_kg' => '0.5',
        ], $overrides);
    }

    public function test_index_returns_only_sellable_by_default(): void
    {
        Product::factory()->count(3)->create();           // enabled
        Product::factory()->count(2)->disabled()->create();

        $res = $this->getJson('/api/v1/products');

        $res->assertOk();
        $this->assertSame(3, $res->json('meta.total'));
    }

    public function test_admin_can_list_all_statuses(): void
    {
        Product::factory()->count(3)->create();
        Product::factory()->count(2)->disabled()->create();

        $res = $this->getJson('/api/v1/products?all=true');

        $this->assertSame(5, $res->json('meta.total'));
    }

    public function test_it_creates_a_product(): void
    {
        $res = $this->postJson('/api/v1/products', $this->validPayload());

        $res->assertCreated()
            ->assertJsonPath('data.sku', 'TST-001')
            ->assertJsonPath('data.category.name', 'Electronics');
        $this->assertDatabaseHas('products', ['sku' => 'TST-001']);
    }

    public function test_create_requires_name(): void
    {
        $this->postJson('/api/v1/products', $this->validPayload(['name' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_create_rejects_duplicate_sku(): void
    {
        Product::factory()->create(['sku' => 'DUP-1']);

        $this->postJson('/api/v1/products', $this->validPayload(['sku' => 'DUP-1']))
            ->assertStatus(422)->assertJsonValidationErrors('sku');
    }

    public function test_create_rejects_negative_price_and_stock(): void
    {
        $this->postJson('/api/v1/products', $this->validPayload(['price' => '-1']))
            ->assertStatus(422)->assertJsonValidationErrors('price');

        $this->postJson('/api/v1/products', $this->validPayload(['stock' => -3, 'sku' => 'TST-002']))
            ->assertStatus(422)->assertJsonValidationErrors('stock');
    }

    public function test_create_rejects_unknown_category(): void
    {
        $this->postJson('/api/v1/products', $this->validPayload(['category_id' => 999]))
            ->assertStatus(422)->assertJsonValidationErrors('category_id');
    }

    public function test_create_rejects_date_serial_weight(): void
    {
        $this->postJson('/api/v1/products', $this->validPayload(['weight_kg' => '46146']))
            ->assertStatus(422)->assertJsonValidationErrors('weight_kg');
    }

    public function test_update_allows_keeping_own_sku(): void
    {
        $product = Product::factory()->create(['sku' => 'KEEP-1', 'price' => '5.00']);

        $this->patchJson("/api/v1/products/{$product->id}", ['sku' => 'KEEP-1', 'price' => '7.50'])
            ->assertOk()->assertJsonPath('data.price', '7.50');
    }

    public function test_destroy_soft_deletes(): void
    {
        $product = Product::factory()->create();

        $this->deleteJson("/api/v1/products/{$product->id}")->assertNoContent();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->getJson("/api/v1/products/{$product->id}")->assertNotFound();
    }

    public function test_missing_product_returns_consistent_404(): void
    {
        $this->getJson('/api/v1/products/999999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
