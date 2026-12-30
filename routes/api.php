<?php

use App\Http\Controllers\Api\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
    Route::middleware('ability:stock:read')->group(function () {
        Route::get('products', [StockController::class, 'index']);
        Route::get('products/{product:sku}', [StockController::class, 'show']);
    });
    Route::post('products/{product:sku}/movements', [StockController::class, 'store'])->middleware('ability:stock:write');
});
