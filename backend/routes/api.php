<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ReferenceController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

/*
 * Versioned API (/api/v1). Controllers live under App\Http\Controllers\Api\V1.
 * All responses are JSON (ForceJsonResponse middleware on the api group).
 * The application requires login: only /health and /login are public; every
 * other endpoint requires a Sanctum bearer token (auth:sanctum).
 */
Route::prefix('v1')->middleware('throttle:120,1')->group(function () {
    // --- Public ---
    Route::get('/health', fn (): JsonResponse => response()->json([
        'status' => 'ok',
        'service' => 'backend',
    ]));

    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // --- Authenticated (everything else) ---
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        // Reference data for selectors.
        Route::get('/categories', [ReferenceController::class, 'categories']);
        Route::get('/statuses', [ReferenceController::class, 'statuses']);

        // Product CRUD + search (search via ?q= on index).
        Route::apiResource('products', ProductController::class);

        // Orders: list + per-order item detail (read-only).
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);

        // User management.
        Route::apiResource('users', UserController::class);

        // Mutating / expensive endpoints: tighter throttle.
        Route::middleware('throttle:30,1')->group(function () {
            Route::post('/checkout', [CheckoutController::class, 'store']);
            Route::post('/import', [ImportController::class, 'store']);
        });
    });
});
