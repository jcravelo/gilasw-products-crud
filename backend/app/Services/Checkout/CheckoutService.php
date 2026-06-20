<?php

namespace App\Services\Checkout;

use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Models\Product;
use App\Models\Status;
use Illuminate\Support\Facades\DB;

// Stock check, decrement, payment and order creation run in one transaction;
// rows are locked FOR UPDATE so concurrent checkouts cannot oversell.
class CheckoutService
{
    public function __construct(private readonly FakePaymentService $payment) {}

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     *
     * @throws CheckoutException
     */
    public function checkout(array $items): Order
    {
        return DB::transaction(function () use ($items) {
            $lines = [];
            $total = 0.0;

            foreach ($items as $item) {
                $productId = (int) $item['product_id'];
                $qty = (int) $item['quantity'];

                // Lock the row to serialise concurrent checkouts on this product.
                $product = Product::query()->lockForUpdate()->find($productId);

                if ($product === null) {
                    throw new CheckoutException("Product {$productId} does not exist.");
                }

                if ($product->status_id !== Status::ENABLE) {
                    throw new CheckoutException("Product {$product->sku} is not available for purchase.");
                }

                if ((float) $product->price <= 0) {
                    throw new CheckoutException("Product {$product->sku} has no price and cannot be purchased.");
                }

                if ($product->stock < $qty) {
                    throw new CheckoutException(
                        "Insufficient stock for {$product->sku}: requested {$qty}, available {$product->stock}."
                    );
                }

                $product->stock -= $qty;
                $product->save();

                $unitPrice = (float) $product->price;
                $lineTotal = round($unitPrice * $qty, 2);
                $total += $lineTotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $payment = $this->payment->charge(round($total, 2));
            if (! $payment->success) {
                throw new CheckoutException('Payment was declined.');
            }

            $order = Order::create([
                'reference' => $payment->reference,
                'status' => 'paid',
                'total' => round($total, 2),
            ]);

            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            return $order->load('items.product');
        });
    }
}
