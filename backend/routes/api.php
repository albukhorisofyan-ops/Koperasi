<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PublicCheckoutController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\EnsurePublicCheckoutEnabled;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['message' => 'koperasi api ok']);
});

// Public catalog (Pelanggan)
Route::get('/products', [ProductController::class, 'index']);

// Optional public catalog checkout (Pelanggan)
Route::post('/public/checkout', [PublicCheckoutController::class, 'checkout'])
    ->middleware([EnsurePublicCheckoutEnabled::class, 'throttle:20,1']);

// Admin/Kasir authentication
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// Admin/Kasir area
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Products & Management
    Route::post('/products', [ProductController::class, 'store']);
    Route::post('/products/{id}/image', [ProductController::class, 'updateImage']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::post('/products/{id}/restock', [ProductController::class, 'restock']);
    Route::patch('/products/{id}/deactivate', [ProductController::class, 'deactivate']);

    // Checkout & Simulation
    Route::post('/checkout', [CheckoutController::class, 'checkout']);
    Route::post('/simulate-online-purchase', [SimulationController::class, 'simulateOnlinePurchase']);

    // Demo edge case (T19)
    Route::post('/demo/edge-case', [DemoController::class, 'edgeCase']);

    // Transactions History
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/{id}', [TransactionController::class, 'show']);
});
