<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StoreController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

// ---- Tienda (pública) ----
Route::prefix('store')->group(function () {
    Route::get('/meta', [StoreController::class, 'meta']);
    Route::get('/home', [StoreController::class, 'home']);
    Route::get('/products', [StoreController::class, 'products']);
    Route::get('/products/{slug}', [StoreController::class, 'product']);
    Route::get('/variants', [StoreController::class, 'variants']);
    Route::post('/quote', [StoreController::class, 'quote'])->middleware('throttle:60,1');
    Route::post('/checkout', [StoreController::class, 'checkout'])->middleware('throttle:10,1');
    Route::get('/orders/{token}', [StoreController::class, 'order'])->middleware('throttle:30,1');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ---- Mi cuenta (clientes) ----
    Route::get('/account/orders', [AccountController::class, 'orders']);
    Route::get('/account/orders/{id}', [AccountController::class, 'order'])->whereNumber('id');

    // ---- Panel de control (admin y empleados) ----
    Route::prefix('admin')->middleware('role:staff')->group(function () {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index']);

        Route::patch('/products/{product}/toggle', [Admin\ProductController::class, 'toggle']);
        Route::post('/products/{product}/images', [Admin\ProductController::class, 'uploadImages']);
        Route::put('/products/{product}/images/order', [Admin\ProductController::class, 'sortImages']);
        Route::delete('/products/{product}/images/{image}', [Admin\ProductController::class, 'destroyImage']);
        Route::apiResource('products', Admin\ProductController::class);

        Route::apiResource('categories', Admin\CategoryController::class)->except('show');
        Route::apiResource('brands', Admin\BrandController::class)->except('show');
        Route::apiResource('orders', Admin\OrderController::class)->only(['index', 'show', 'update']);
        Route::apiResource('customers', Admin\CustomerController::class)->only(['index', 'show', 'update']);
        Route::apiResource('coupons', Admin\CouponController::class)->except('show');

        // ---- Solo administrador ----
        Route::middleware('role:admin')->group(function () {
            Route::apiResource('users', Admin\UserController::class)->except('show');
            Route::get('/settings', [Admin\SettingController::class, 'show']);
            Route::put('/settings', [Admin\SettingController::class, 'update']);
        });
    });
});
