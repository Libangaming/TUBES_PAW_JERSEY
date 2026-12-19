<?php

use App\Http\Controllers\AdminController;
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

// Shared owner and staff workspace: orders and stock management.
Route::middleware(['auth', 'role:owner,admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
    Route::put('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');

    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/sales-report', [AdminController::class, 'salesReport'])->name('reports');

    Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
    Route::get('/orders/{orderCode}/receipt', [AdminController::class, 'showOrderReceipt'])->name('orders.receipt');
    Route::post('/orders/{id}/approve', [AdminController::class, 'approveOrder'])->name('orders.approve');
    Route::post('/orders/{id}/reject', [AdminController::class, 'rejectOrder'])->name('orders.reject');
    Route::post('/orders/{id}/progress', [AdminController::class, 'updateProgress'])->name('orders.progress');
    Route::post('/orders/{id}/ship', [AdminController::class, 'shipOrder'])->name('orders.ship');
    Route::post('/orders/{id}/complete', [AdminController::class, 'completeOrder'])->name('orders.complete');
    Route::delete('/orders/{id}', [AdminController::class, 'destroyOrder'])->name('orders.destroy');

    Route::get('/products', [AdminController::class, 'products'])->name('products');
    Route::put('/products/{id}/stock', [AdminController::class, 'updateProductStock'])->name('products.stock');
});

// Owner-only workspace: reports, master templates, and user administration.
Route::middleware(['auth', 'role:owner'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/products', [AdminController::class, 'storeProduct'])->name('products.store');
    Route::put('/products/{id}', [AdminController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{id}', [AdminController::class, 'destroyProduct'])->name('products.destroy');

    Route::get('/templates', [AdminController::class, 'templates'])->name('templates');
    Route::post('/templates', [AdminController::class, 'storeTemplate'])->name('templates.store');
    Route::put('/templates/{id}', [AdminController::class, 'updateTemplate'])->name('templates.update');
    Route::delete('/templates/{id}', [AdminController::class, 'destroyTemplate'])->name('templates.destroy');

    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{id}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{id}', [AdminController::class, 'destroyUser'])->name('users.destroy');
});
