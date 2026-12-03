<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Panitia\PanitiaController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/event', [EventController::class, 'index'])->name('events.index');
Route::get('/event/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('/event/{event}/live', [EventController::class, 'live'])->middleware('throttle:live')->name('events.live');
Route::get('/event/{event}/kandidat/{candidate}', [EventController::class, 'candidate'])->name('events.candidate');

Route::get('/toko', ShopController::class)->name('shop');
Route::view('/bantuan', 'pages.help')->name('help');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'sendOtp'])->middleware('throttle:otp-send')->name('login.send');
    Route::get('/masuk/verifikasi', [AuthController::class, 'showVerify'])->name('login.verify');
    Route::post('/masuk/verifikasi', [AuthController::class, 'verify'])->middleware('throttle:otp-verify')->name('login.verify.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::get('/checkout/{product}', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout/{product}', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
    Route::get('/pesanan/{order}', [CheckoutController::class, 'show'])->name('orders.show');

    Route::post('/vote/{candidate}', [VoteController::class, 'store'])->middleware('throttle:vote')->name('vote.store');

    Route::get('/dompet', WalletController::class)->name('wallet');
    Route::get('/akun', [AccountController::class, 'show'])->name('account');
    Route::put('/akun', [AccountController::class, 'update'])->name('account.update');

    Route::middleware('role:panitia')->prefix('panitia')->name('panitia.')->group(function () {
        Route::get('/', [PanitiaController::class, 'index'])->name('index');
        Route::get('/event/{event}/export', [PanitiaController::class, 'export'])->name('export');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::put('/konversi', [AdminController::class, 'updateProducts'])->name('products.update');
        Route::get('/konversi/baru', [CatalogController::class, 'productForm'])->name('products.create');
        Route::post('/konversi/baru', [CatalogController::class, 'productSave'])->name('products.store');
        Route::get('/konversi/{product}/ubah', [CatalogController::class, 'productForm'])->name('products.edit');
        Route::put('/konversi/{product}/ubah', [CatalogController::class, 'productSave'])->name('products.save');
        Route::delete('/konversi/{product}', [CatalogController::class, 'productDelete'])->name('products.destroy');
        Route::get('/event/baru', [CatalogController::class, 'eventForm'])->name('events.create');
        Route::post('/event/baru', [CatalogController::class, 'eventSave'])->name('events.store');
        Route::get('/event/{event}/ubah', [CatalogController::class, 'eventForm'])->name('events.edit');
        Route::put('/event/{event}/ubah', [CatalogController::class, 'eventSave'])->name('events.save');
        Route::delete('/event/{event}', [CatalogController::class, 'eventDelete'])->name('events.destroy');
        Route::patch('/event/{event}/tayang', [AdminController::class, 'toggleEvent'])->name('events.toggle');
        Route::patch('/vote/{vote}/moderasi', [AdminController::class, 'toggleVote'])->name('votes.toggle');
        Route::patch('/user/{user}/blokir', [AdminController::class, 'toggleBlock'])->name('users.toggle');
        Route::get('/{section?}', [AdminController::class, 'index'])->name('index');
    });
});
