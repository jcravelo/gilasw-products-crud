<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\Checkout\CheckoutService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    // Purchase the cart; returns the order confirmation. Business failures
    // surface as 422 via CheckoutException.
    public function store(CheckoutRequest $request, CheckoutService $checkout): JsonResponse
    {
        $order = $checkout->checkout($request->validated()['items']);

        return (new OrderResource($order))->response()->setStatusCode(201);
    }
}
