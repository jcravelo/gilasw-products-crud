<?php

use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ReferenceController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

/*
 * Versioned API (/api/v1). Controllers live under App\Http\Controllers\Api\V1.
 * All responses are JSON (ForceJsonResponse middleware on the api group).
 * A baseline rate limit protects the group; writes are throttled tighter.
 */
Route::prefix('v1')->middleware('throttle:120,1')->group(function () {
    Route::get('/health', fn (): JsonResponse => response()->json([
        'status' => 'ok',
        'service' => 'backend',
    ]));

    // Reference data for selectors.
    Route::get('/categories', [ReferenceController::class, 'categories']);
    Route::get('/statuses', [ReferenceController::class, 'statuses']);

    // Product CRUD + search (search via ?q= on index).
    Route::apiResource('products', ProductController::class);

    // Orders: list + per-order item detail (read-only).
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);

    // Mutating / expensive endpoints: tighter throttle.
    Route::middleware('throttle:30,1')->group(function () {
        Route::post('/checkout', [CheckoutController::class, 'store']);
        Route::post('/import', [ImportController::class, 'store']);
    });
});
