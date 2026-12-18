<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KdsController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\MenuController;
use Illuminate\Support\Facades\Route;

// Customer QR Ordering Routes (No login required)
Route::get('/', [MenuController::class, 'index'])->name('customer.menu');
Route::get('/qr/{token}', [MenuController::class, 'scanQr'])->name('customer.qr');
Route::get('/menu/product/{product}', [MenuController::class, 'productDetails'])
    ->middleware('throttle:60,1')
    ->name('customer.product.details');

Route::get('/cart', [CartController::class, 'index'])->name('customer.cart');
Route::post('/cart/add', [CartController::class, 'add'])
    ->middleware('throttle:30,1')
    ->name('customer.cart.add');
Route::patch('/cart/{cartKey}', [CartController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('customer.cart.update');
Route::delete('/cart/{cartKey}', [CartController::class, 'remove'])
    ->middleware('throttle:30,1')
    ->name('customer.cart.remove');

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('customer.checkout.store');

Route::get('/order/{token}', [CheckoutController::class, 'track'])->name('customer.order.track');
Route::get('/order/{token}/status', [CheckoutController::class, 'trackStatus'])
    ->middleware('throttle:60,1')
    ->name('customer.order.status');

// Admin & Staff Routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.submit');

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->middleware('permission:orders.view')
            ->name('orders.index');
        Route::get('/orders/poll', [AdminOrderController::class, 'poll'])
            ->middleware('permission:orders.view')
            ->name('orders.poll');
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])
            ->middleware('permission:orders.update')
            ->name('orders.status');
        Route::get('/orders/{order}/receipt', [AdminOrderController::class, 'receipt'])
            ->middleware('permission:orders.view')
            ->name('orders.receipt');

        Route::get('/kds', [KdsController::class, 'index'])
            ->middleware('permission:kds.view')
            ->name('kds.index');

        // Placeholders for Stages 5–7 (implemented next)
        Route::view('/products', 'admin.dashboard')->middleware('permission:products.manage')->name('products.index');
        Route::view('/categories', 'admin.dashboard')->middleware('permission:categories.manage')->name('categories.index');
        Route::view('/ingredients', 'admin.dashboard')->middleware('permission:ingredients.manage')->name('ingredients.index');
        Route::view('/recipes', 'admin.dashboard')->middleware('permission:recipes.manage')->name('recipes.index');
        Route::view('/inventory', 'admin.dashboard')->middleware('permission:inventory.manage')->name('inventory.index');
        Route::view('/tables', 'admin.dashboard')->middleware('permission:tables.manage')->name('tables.index');
        Route::view('/reports', 'admin.dashboard')->middleware('permission:reports.view')->name('reports.index');
        Route::view('/settings', 'admin.dashboard')->middleware('permission:settings.manage')->name('settings.index');
        Route::view('/users', 'admin.dashboard')->middleware('permission:users.manage')->name('users.index');
    });
});
