<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\PanitiaController;
use App\Http\Controllers\Api\PublicController;
use Illuminate\Support\Facades\Route;

/*
 * API by.vote. Semua dipanggil frontend terpisah lewat fetch + header Authorization: Bearer <token>.
 * Prefix /api ditambahkan otomatis oleh Laravel.
 */

// Publik
Route::get('/home', [PublicController::class, 'home']);
Route::get('/events', [PublicController::class, 'events']);
Route::get('/events/{event}', [PublicController::class, 'event']);
Route::get('/events/{event}/live', [PublicController::class, 'live'])->middleware('throttle:live');
Route::get('/events/{event}/candidates/{candidate}', [PublicController::class, 'candidate']);
Route::get('/shop', [PublicController::class, 'shop']);
Route::get('/products/{product}', [PublicController::class, 'product']);

// Masuk dengan OTP
Route::post('/auth/otp', [AuthController::class, 'sendOtp'])->middleware('throttle:otp-send');
Route::post('/auth/verify', [AuthController::class, 'verify'])->middleware('throttle:otp-verify');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Pelanggan (admin & panitia ditolak)
    Route::middleware('customer')->group(function () {
        Route::get('/payment-methods', [CustomerController::class, 'paymentMethods']);
        Route::post('/checkout/{product}', [CustomerController::class, 'checkout'])->middleware('throttle:checkout');
        Route::get('/orders/{order}', [CustomerController::class, 'order']);
        Route::get('/candidates/{candidate}/return', [CustomerController::class, 'returnTarget']);
        Route::post('/vote/{candidate}', [CustomerController::class, 'vote'])->middleware('throttle:vote');
        Route::get('/wallet', [CustomerController::class, 'wallet']);
        Route::get('/account', [CustomerController::class, 'account']);
        Route::put('/account', [CustomerController::class, 'updateAccount']);
    });

    Route::middleware('role:panitia')->prefix('panitia')->group(function () {
        Route::get('/', [PanitiaController::class, 'index']);
        Route::get('/events/{event}/export', [PanitiaController::class, 'export']);
    });

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/counts', [AdminController::class, 'counts']);
        Route::get('/summary', [AdminController::class, 'summary']);
        Route::get('/moderation', [AdminController::class, 'moderation']);
        Route::patch('/votes/{vote}/toggle', [AdminController::class, 'toggleVote']);
        Route::get('/audit', [AdminController::class, 'audit']);
        Route::get('/accounts', [AdminController::class, 'accounts']);
        Route::patch('/users/{user}/toggle-block', [AdminController::class, 'toggleBlock']);

        Route::get('/products', [AdminController::class, 'products']);
        Route::put('/products', [AdminController::class, 'updateProducts']);
        Route::post('/products', [AdminController::class, 'saveProduct']);
        Route::put('/products/{product}', [AdminController::class, 'saveProduct']);
        Route::delete('/products/{product}', [AdminController::class, 'deleteProduct']);

        Route::get('/events', [AdminController::class, 'events']);
        Route::post('/events', [AdminController::class, 'saveEvent']);
        Route::put('/events/{event}', [AdminController::class, 'saveEvent']);
        Route::patch('/events/{event}/toggle', [AdminController::class, 'toggleEvent']);
        Route::delete('/events/{event}', [AdminController::class, 'deleteEvent']);
    });
});
