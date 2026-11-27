<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomDesign\CustomDesignAuthController;
use App\Http\Controllers\CustomDesign\CustomDesignController;
use App\Http\Controllers\Admin\CustomDesignAdminController;

Route::get('/', function () {
    return redirect()->route('custom-design.create');
});

// Auth Routes
Route::get('/custom-login', [CustomDesignAuthController::class, 'showLoginForm'])->name('login');
Route::post('/custom-login', [CustomDesignAuthController::class, 'login'])->name('custom-design.login.post');
Route::get('/custom-register', [CustomDesignAuthController::class, 'showRegisterForm'])->name('custom-design.register');
Route::post('/custom-register', [CustomDesignAuthController::class, 'register'])->name('custom-design.register.post');
Route::post('/custom-logout', [CustomDesignAuthController::class, 'logout'])->name('custom-design.logout');

// Public / Guest bisa melihat halaman builder
Route::get('/custom-jersey', [CustomDesignController::class, 'create'])->name('custom-design.create');

// Customer Routes (Wajib Login)
Route::middleware('auth')->prefix('custom-jersey')->name('custom-design.')->group(function () {
    Route::get('/my-orders', [CustomDesignController::class, 'myOrders'])->name('my-orders');
    Route::post('/', [CustomDesignController::class, 'store'])->name('store');
    Route::get('/{orderCode}/review', [CustomDesignController::class, 'preview'])->name('preview');
    Route::post('/{orderCode}/revision', [CustomDesignController::class, 'requestRevision'])->name('revision');
    Route::post('/{orderCode}/pay-initial', [CustomDesignController::class, 'submitInitialPayment'])->name('pay-initial');
    Route::post('/{orderCode}/pay-final', [CustomDesignController::class, 'submitFinalPayment'])->name('pay-final');
    Route::post('/{orderCode}/received', [CustomDesignController::class, 'confirmReceived'])->name('received');
});

// Admin Routes (Wajib Login)
Route::middleware('auth')->prefix('admin/custom-jersey')->name('custom-design.admin.')->group(function () {
    Route::get('/', [CustomDesignAdminController::class, 'index'])->name('index');
    Route::get('/orders', [CustomDesignAdminController::class, 'orders'])->name('orders');
    Route::post('/{id}/approve', [CustomDesignAdminController::class, 'approveDesign'])->name('approve');
    Route::post('/{id}/reject', [CustomDesignAdminController::class, 'rejectDesign'])->name('reject');
    Route::delete('/{id}', [CustomDesignAdminController::class, 'destroyOrder'])->name('destroy');
    Route::post('/{id}/progress', [CustomDesignAdminController::class, 'updateProgress'])->name('progress');
    Route::post('/{id}/ship', [CustomDesignAdminController::class, 'shipOrder'])->name('ship');

    // Profile Admin
    Route::get('/profile', [CustomDesignAdminController::class, 'profile'])->name('profile');
    Route::post('/profile', [CustomDesignAdminController::class, 'updateProfile'])->name('profile.update');

    // Master Data
    Route::get('/templates', [CustomDesignAdminController::class, 'templates'])->name('templates');
    Route::post('/templates', [CustomDesignAdminController::class, 'storeTemplate'])->name('templates.store');
    Route::delete('/templates/{id}', [CustomDesignAdminController::class, 'destroyTemplate'])->name('templates.destroy');
    Route::get('/customers', [CustomDesignAdminController::class, 'customers'])->name('customers');
});