<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

// Home & Auth
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetPasswordLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Public Catalog & Custom Jersey Builder
Route::get('/shop', [ShopController::class, 'catalog'])->name('shop.catalog');
Route::get('/shop/product/{id}', [ShopController::class, 'productDetail'])->name('shop.product');
Route::get('/custom-jersey/player-template', [ShopController::class, 'downloadPlayerTemplate'])->name('shop.custom.player-template');

// Customer Protected Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/cart', [ShopController::class, 'cart'])->name('shop.cart');
    Route::post('/cart/add/{id}', [ShopController::class, 'addToCart'])->name('shop.cart.add');
    Route::patch('/cart/update/{key}', [ShopController::class, 'updateCart'])->name('shop.cart.update');
    Route::delete('/cart/remove/{key}', [ShopController::class, 'removeFromCart'])->name('shop.cart.remove');

    Route::post('/custom-jersey/checkout', [ShopController::class, 'prepareCustomCheckout'])->name('shop.custom.checkout');
    Route::get('/checkout', [ShopController::class, 'checkout'])->name('shop.checkout');
    Route::post('/checkout/process', [ShopController::class, 'processOrder'])->name('shop.checkout.process');

    Route::get('/invoice/{orderCode}', [ShopController::class, 'invoice'])->name('shop.invoice');
    Route::post('/invoice/{orderCode}/pay', [ShopController::class, 'uploadPayment'])->name('shop.invoice.pay');
    Route::post('/invoice/{orderCode}/revision', [ShopController::class, 'requestRevision'])->name('shop.invoice.revision');
    Route::post('/invoice/{orderCode}/received', [ShopController::class, 'confirmReceived'])->name('shop.invoice.received');
    Route::get('/my-orders', [ShopController::class, 'myOrders'])->name('shop.my-orders');
});

// Shared owner and staff workspace: orders, stock management, and sales reports.
Route::middleware(['auth', 'role:owner,admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/sales-report', [ReportController::class, 'salesReport'])->name('reports');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders');
    Route::get('/orders/{orderCode}/receipt', [OrderController::class, 'showReceipt'])->name('orders.receipt');
    Route::post('/orders/{id}/approve', [OrderController::class, 'approve'])->name('orders.approve');
    Route::post('/orders/{id}/reject', [OrderController::class, 'reject'])->name('orders.reject');
    Route::post('/orders/{id}/progress', [OrderController::class, 'updateProgress'])->name('orders.progress');
    Route::post('/orders/{id}/ship', [OrderController::class, 'ship'])->name('orders.ship');
    Route::post('/orders/{id}/complete', [OrderController::class, 'complete'])->name('orders.complete');
    Route::delete('/orders/{id}', [OrderController::class, 'destroy'])->name('orders.destroy');

    Route::get('/products', [ProductController::class, 'index'])->name('products');
    Route::put('/products/{id}/stock', [ProductController::class, 'updateStock'])->name('products.stock');
});

// Owner-only workspace: master products/templates, user administration, and admin activity logs.
Route::middleware(['auth', 'role:owner'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update');
    Route::patch('/products/{id}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/templates', [TemplateController::class, 'index'])->name('templates');
    Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
    Route::put('/templates/{id}', [TemplateController::class, 'update'])->name('templates.update');
    Route::delete('/templates/{id}', [TemplateController::class, 'destroy'])->name('templates.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs');
});
