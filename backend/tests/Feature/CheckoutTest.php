<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([StatusSeeder::class, CategorySeeder::class]);
        Sanctum::actingAs(User::factory()->create()); // app requires login
    }

    public function test_successful_purchase_decrements_stock_and_records_order(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'price' => '10.00']);

        $res = $this->postJson('/api/v1/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.total', '20.00');
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id, 'quantity' => 2, 'unit_price' => '10.00',
        ]);
    }

    public function test_non_sellable_product_cannot_be_purchased(): void
    {
        $product = Product::factory()->disabled()->create(['stock' => 5]);

        $this->postJson('/api/v1/checkout', ['items' => [['product_id' => $product->id, 'quantity' => 1]]])
            ->assertStatus(422);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_zero_price_product_cannot_be_purchased(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'price' => '0.00']);

        $this->postJson('/api/v1/checkout', ['items' => [['product_id' => $product->id, 'quantity' => 1]]])
            ->assertStatus(422);
    }

    public function test_overbuying_is_rejected_and_stock_unchanged(): void
    {
        $product = Product::factory()->create(['stock' => 3]);

        $this->postJson('/api/v1/checkout', ['items' => [['product_id' => $product->id, 'quantity' => 99]]])
            ->assertStatus(422);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_validation_rejects_empty_cart_and_zero_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->postJson('/api/v1/checkout', ['items' => []])->assertStatus(422);
        $this->postJson('/api/v1/checkout', ['items' => [['product_id' => $product->id, 'quantity' => 0]]])
            ->assertStatus(422);
    }

    public function test_stock_never_goes_negative_under_sequential_depletion(): void
    {
        // The overselling guard: with stock=1, the first purchase succeeds and the
        // second is rejected — stock lands at 0, never below. (True parallel
        // locking is verified against MariaDB in the integration run.)
        $product = Product::factory()->create(['stock' => 1, 'price' => '5.00']);
        $body = ['items' => [['product_id' => $product->id, 'quantity' => 1]]];

        $this->postJson('/api/v1/checkout', $body)->assertCreated();
        $this->postJson('/api/v1/checkout', $body)->assertStatus(422);

        $this->assertSame(0, $product->fresh()->stock);
    }
}
