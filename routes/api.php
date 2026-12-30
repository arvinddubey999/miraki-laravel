<?php

use App\Http\Controllers\Api\V1\ApiController;
use Illuminate\Support\Facades\Route;

// Centralized REST API v1 — reusable for future Flutter Android/iOS applications!
Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [ApiController::class, 'login']);
    Route::get('/categories', [ApiController::class, 'categories']);
    Route::get('/banners', [ApiController::class, 'banners']);
    Route::get('/products', [ApiController::class, 'products']);
    Route::get('/products/{slug}', [ApiController::class, 'productDetail']);
    Route::get('/shipping/delhivery/serviceability/{pincode}', [ApiController::class, 'checkPincode']);
    Route::post('/shipping/delhivery/webhook', [ApiController::class, 'delhiveryWebhook']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/orders/my', [ApiController::class, 'myOrders']);
    });
});
