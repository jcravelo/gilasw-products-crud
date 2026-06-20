<?php

namespace App\Services\Checkout;

final class PaymentResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $reference,
    ) {}
}
