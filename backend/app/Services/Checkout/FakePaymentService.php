<?php

namespace App\Services\Checkout;

use Illuminate\Support\Str;

// Fake payment: no card data, no provider. Returns a pseudo reference and, by
// config, always succeeds. The success flag is overridable to test failures.
class FakePaymentService
{
    public function charge(float $amount): PaymentResult
    {
        $succeeds = (bool) config('checkout.payment_succeeds', true);

        if (! $succeeds) {
            return new PaymentResult(false, null);
        }

        return new PaymentResult(true, 'FAKE-'.strtoupper(Str::random(16)));
    }
}
