<?php

use Illuminate\Support\Facades\Route;

// PUBLIC CONTROLLERS
use App\Http\Controllers\Api\Public\CategoryController;
use App\Http\Controllers\Api\Public\ProductController;
use App\Http\Controllers\Api\Public\CartController;
use App\Http\Controllers\Api\Public\RajaOngkirController;
use App\Http\Controllers\Api\Public\CheckoutController;
use App\Http\Controllers\Api\Public\CallbackController;

Route::post('/callback', CallbackController::class)
    ->name('callback.midtrans');

Route::middleware('auth:api')->group(function () {

    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->name('public.checkout');

});
// ==========================================
// ROUTE GROUP CUSTOMER
// ==========================================

Route::prefix('customer')->group(function () {

    // REGISTER
    Route::post('/register',
        \App\Http\Controllers\Api\Customer\RegisterController::class
    )->name('customer.register');

    // LOGIN
    Route::post('/login',
        \App\Http\Controllers\Api\Customer\LoginController::class
    )->name('customer.login');

    // LOGOUT
    Route::post('/logout',
        \App\Http\Controllers\Api\Customer\LogoutController::class
    )->name('customer.logout');

    // MY ORDERS
    Route::get('/my-orders',
        [\App\Http\Controllers\Api\Customer\MyOrderController::class, 'index']
    )->name('customer.my-orders');

    Route::get('/my-orders/{snap_token}',
        [\App\Http\Controllers\Api\Customer\MyOrderController::class, 'show']
    )->name('customer.my-orders.show');

 // PROFILE
    Route::get('/profile', [
        \App\Http\Controllers\Api\Customer\MyProfileController::class,
        'index'
    ])->name('customer.profile');

    Route::post('/profile', [
        \App\Http\Controllers\Api\Customer\MyProfileController::class,
        'update'
    ])->name('customer.profile.update');

    // RATINGS
    Route::post('/ratings',
        \App\Http\Controllers\Api\Customer\RatingController::class
    )->name('customer.ratings');

});


// ==========================================
// ROUTE GROUP PUBLIC
// ==========================================

Route::prefix('public')->group(function () {

    // SLIDERS
    Route::get('/sliders',
        \App\Http\Controllers\Api\Public\SliderController::class
    )->name('public.sliders');

    // CATEGORIES
    Route::get('/categories',
        [CategoryController::class, 'index']
    )->name('public.categories');

    // DETAIL CATEGORY
    Route::get('/categories/{slug}',
        [CategoryController::class, 'show']
    )->name('public.categories.show');

    // PRODUCTS
    Route::get('/products',
        [ProductController::class, 'index']
    )->name('public.products');

    // PRODUCTS POPULER
    Route::get('/products-populer',
        [ProductController::class, 'productPopular']
    )->name('public.products.popular');

    // DETAIL PRODUCT
    Route::get('/products/{slug}',
        [ProductController::class, 'show']
    )->name('public.products.show');


    // ======================================
    // ROUTE RAJAONGKIR
    // ======================================

    // SEARCH DESTINATION
    Route::get('/search-destination',
        [RajaOngkirController::class, 'searchDestination']
    )->name('public.search-destination');

    // CHECK ONGKIR
    Route::post('/check-ongkir',
        [RajaOngkirController::class, 'checkOngkir']
    )->name('public.check-ongkir');


    // ======================================
    // ROUTE CART (LOGIN REQUIRED)
    // ======================================

    Route::middleware('auth:api')->group(function () {

        // MENAMPILKAN CART
        Route::get('/carts',
            [CartController::class, 'index']
        )->name('public.carts');

        // MENAMBAHKAN CART
        Route::post('/carts',
            [CartController::class, 'store']
        )->name('public.carts.store');

        // MENAMBAH QTY
        Route::post('/carts/increment',
            [CartController::class, 'incrementCart']
        )->name('public.carts.increment');

        // MENGURANGI QTY
        Route::post('/carts/decrement',
            [CartController::class, 'decrementCart']
        )->name('public.carts.decrement');

        // MENGHAPUS CART
        Route::delete('/carts/{id}',
            [CartController::class, 'destroy']
        )->name('public.carts.destroy');

    });

});