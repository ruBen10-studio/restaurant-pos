<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\IngredientController as AdminIngredientController;
use App\Http\Controllers\Admin\InventoryController as AdminInventoryController;
use App\Http\Controllers\Admin\KdsController;
use App\Http\Controllers\Admin\ModifierController as AdminModifierController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\RecipeController as AdminRecipeController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\TableController as AdminTableController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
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

        // Stage 5: Products, Categories, Customizations, Tables & QR Codes
        Route::middleware('permission:products.manage')->group(function () {
            Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
            Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
            Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
            Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
            Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
            Route::patch('/products/{product}/sold-out', [AdminProductController::class, 'toggleSoldOut'])->name('products.sold-out');
            Route::patch('/products/{product}/archive', [AdminProductController::class, 'toggleArchive'])->name('products.archive');

            Route::get('/modifiers', [AdminModifierController::class, 'index'])->name('modifiers.index');
            Route::post('/modifiers/{group}/options', [AdminModifierController::class, 'storeOption'])->name('modifiers.options.store');
            Route::put('/modifiers/options/{option}', [AdminModifierController::class, 'updateOption'])->name('modifiers.options.update');
        });

        Route::middleware('permission:categories.manage')->group(function () {
            Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
            Route::patch('/categories/{category}/toggle', [AdminCategoryController::class, 'toggle'])->name('categories.toggle');
        });

        Route::middleware('permission:tables.manage')->group(function () {
            Route::get('/tables', [AdminTableController::class, 'index'])->name('tables.index');
            Route::post('/tables', [AdminTableController::class, 'store'])->name('tables.store');
            Route::put('/tables/{table}', [AdminTableController::class, 'update'])->name('tables.update');
            Route::patch('/tables/{table}/regenerate-qr', [AdminTableController::class, 'regenerateQr'])->name('tables.qr.regenerate');
            Route::get('/tables/{table}/qr/download', [AdminTableController::class, 'downloadQr'])->name('tables.qr.download');
            Route::get('/tables/{table}/qr/print', [AdminTableController::class, 'printQr'])->name('tables.qr.print');
        });

        // Stage 6: Ingredients, Recipes & Inventory
        Route::middleware('permission:ingredients.manage')->group(function () {
            Route::get('/ingredients', [AdminIngredientController::class, 'index'])->name('ingredients.index');
            Route::post('/ingredients', [AdminIngredientController::class, 'store'])->name('ingredients.store');
            Route::put('/ingredients/{ingredient}', [AdminIngredientController::class, 'update'])->name('ingredients.update');
        });

        Route::middleware('permission:recipes.manage')->group(function () {
            Route::get('/recipes', [AdminRecipeController::class, 'index'])->name('recipes.index');
            Route::post('/recipes', [AdminRecipeController::class, 'store'])->name('recipes.store');
            Route::delete('/recipes/{recipe}', [AdminRecipeController::class, 'destroy'])->name('recipes.destroy');
        });

        Route::middleware('permission:inventory.manage')->group(function () {
            Route::get('/inventory', [AdminInventoryController::class, 'index'])->name('inventory.index');
            Route::post('/inventory/adjust', [AdminInventoryController::class, 'adjust'])->name('inventory.adjust');
        });

        // Stage 7: Reports, Settings & User Management
        Route::middleware('permission:reports.view')->group(function () {
            Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export', [AdminReportController::class, 'exportCsv'])->name('reports.export');
        });

        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
            Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
        });

        Route::middleware('permission:users.manage')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        });
    });
});
