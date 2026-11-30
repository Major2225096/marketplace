<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MakerController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Seller;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// Storefront
Route::get('/', HomeController::class)->name('home');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/products/{product}', [ShopController::class, 'show'])->name('shop.show');
Route::get('/makers', [MakerController::class, 'index'])->name('makers.index');
Route::get('/makers/{seller}', [MakerController::class, 'show'])->name('makers.show');
Route::get('/how-it-works', [PageController::class, 'about'])->name('about');
Route::get('/credits', [PageController::class, 'credits'])->name('credits');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/{product}', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');

Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/{order}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::get('/checkout/{order}/complete', [CheckoutController::class, 'complete'])->name('checkout.complete');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    // Maker studio
    Route::middleware('role:seller')->prefix('studio')->name('seller.')->group(function () {
        Route::get('/', [Seller\DashboardController::class, 'index'])->name('dashboard');
        Route::post('/onboarding', [Seller\OnboardingController::class, 'start'])->name('onboarding.start');
        Route::get('/onboarding/return', [Seller\OnboardingController::class, 'return'])->name('onboarding.return');
        Route::get('/onboarding/refresh', [Seller\OnboardingController::class, 'refresh'])->name('onboarding.refresh');
        Route::resource('products', Seller\ProductController::class)->except('show');
        Route::get('/orders', [Seller\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{sellerOrder}', [Seller\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{sellerOrder}/fulfil', [Seller\OrderController::class, 'fulfil'])->name('orders.fulfil');
    });

    // Platform admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/refunds', [Admin\RefundController::class, 'store'])->name('refunds.store');
        Route::post('/seller-orders/{sellerOrder}/transfer', [Admin\TransferController::class, 'store'])->name('transfers.store');
        Route::get('/makers', [Admin\SellerController::class, 'index'])->name('sellers.index');
        Route::get('/ledger', [Admin\LedgerController::class, 'index'])->name('ledger.index');
    });
});
