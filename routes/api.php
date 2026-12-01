<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\SeedTypeController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\TreeController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/trees', [TreeController::class, 'index']);
    Route::get('/trees/{tree}', [TreeController::class, 'show']);
    Route::post('/trees', [TreeController::class, 'store']);
    Route::post('/trees/{tree}/care', [TreeController::class, 'care']);
    Route::post('/trees/{tree}/harvest', [TreeController::class, 'harvest']);

    Route::get('/seed-types', [SeedTypeController::class, 'index']);

    Route::get('/shop/items', [ShopController::class, 'items']);
    Route::post('/shop/purchases', [ShopController::class, 'purchase']);

    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::post('/inventory/{item}/use', [InventoryController::class, 'use']);
});
