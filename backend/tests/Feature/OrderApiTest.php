<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([StatusSeeder::class, CategorySeeder::class]);
        Sanctum::actingAs(User::factory()->create()); // app requires login
    }

    private function makeOrder(): Order
    {
        $product = Product::factory()->create(['name' => 'Widget', 'sku' => 'WD-1', 'price' => '10.00']);
        $order = Order::create(['reference' => 'FAKE-TEST1', 'status' => 'paid', 'total' => '20.00']);
        $order->items()->create([
            'product_id' => $product->id, 'quantity' => 2,
            'unit_price' => '10.00', 'line_total' => '20.00',
        ]);

        return $order;
    }

    public function test_index_lists_orders_with_item_count_but_no_items(): void
    {
        $this->makeOrder();

        $res = $this->getJson('/api/v1/orders');

        $res->assertOk();
        $this->assertSame(1, $res->json('meta.total'));
        // items_count = number of line items (one product line, qty 2).
        $this->assertSame(1, $res->json('data.0.items_count'));
        $this->assertArrayNotHasKey('items', $res->json('data.0'));
    }

    public function test_show_returns_order_with_item_detail(): void
    {
        $order = $this->makeOrder();

        $res = $this->getJson("/api/v1/orders/{$order->id}");

        $res->assertOk()
            ->assertJsonPath('data.reference', 'FAKE-TEST1')
            ->assertJsonPath('data.items.0.sku', 'WD-1')
            ->assertJsonPath('data.items.0.name', 'Widget')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.line_total', '20.00');
    }

    public function test_missing_order_returns_consistent_404(): void
    {
        $this->getJson('/api/v1/orders/999999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_checkout_then_appears_in_orders_list(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'price' => '12.50']);

        $this->postJson('/api/v1/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $res = $this->getJson('/api/v1/orders');
        $this->assertSame(1, $res->json('meta.total'));
        $this->assertSame('12.50', $res->json('data.0.total'));
    }
}
