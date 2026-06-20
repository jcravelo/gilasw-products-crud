<?php

return [
    /*
     * The fake payment provider's outcome. Always succeeds by default; set
     * CHECKOUT_PAYMENT_SUCCEEDS=false to exercise the payment-failure path.
     */
    'payment_succeeds' => env('CHECKOUT_PAYMENT_SUCCEEDS', true),
];
