<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    StoreController,
    AuthController,
    CartController,
    AccountController,
    AdminController
};

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/shop', [StoreController::class, 'shop'])->name('shop');
Route::get('/products/{product}', [StoreController::class, 'show'])->name('products.show');
Route::view('/about', 'about')->name('about');

// Lacak paket (publik) dan webhook Midtrans
Route::get('/lacak', [\App\Http\Controllers\TrackingController::class, 'index'])
    ->middleware('throttle:30,1,t1')
    ->name('track');

Route::post('/midtrans/notification', [\App\Http\Controllers\MidtransController::class, 'notification'])
    ->name('midtrans.notification');


Route::post('/help', [\App\Http\Controllers\HelpController::class, 'reply'])
    ->middleware('throttle:20,1,t2')
    ->name('help');


// LOGIN DAN REGISTER
Route::middleware('guest')->group(function () {

    // Alamat login untuk kebutuhan middleware Laravel (popup di beranda).
    Route::get('/login', function () {
        session()->reflash();   // pertahankan pesan galat/status ke halaman tujuan

        return redirect('/?auth=login');
    })->name('login');

    Route::get('/register', function () {
        session()->reflash();

        return redirect('/?auth=register');
    })->name('register.page');

    Route::get('/auth/{provider}', [\App\Http\Controllers\SocialController::class, 'redirect'])
        ->whereIn('provider', ['google', 'facebook'])
        ->name('social.redirect');

    Route::get('/auth/{provider}/callback', [\App\Http\Controllers\SocialController::class, 'callback'])
        ->whereIn('provider', ['google', 'facebook'])
        ->middleware('throttle:10,1,t3')
        ->name('social.callback');

    Route::post('/login', [AuthController::class, 'authenticate'])
        ->middleware('throttle:8,1,t4')
        ->name('login.submit');

    Route::post('/register', [AuthController::class, 'store'])
        ->middleware('throttle:5,1,t5')
        ->name('register');

    Route::post('/forgot-password/send-otp', [
        \App\Http\Controllers\PasswordResetOtpController::class,
        'send'
    ])->middleware('throttle:5,1,t6')->name('password.otp.send');

    Route::post('/forgot-password/verify-otp', [
        \App\Http\Controllers\PasswordResetOtpController::class,
        'verify'
    ])->middleware('throttle:10,1,t7')->name('password.otp.verify');

    Route::post('/forgot-password/reset', [
        \App\Http\Controllers\PasswordResetOtpController::class,
        'reset'
    ])->middleware('throttle:5,1,t8')->name('password.otp.reset');

});


Route::get('/cart', [CartController::class, 'index'])->name('cart');

Route::post('/cart/{product}', [CartController::class, 'add'])
    ->name('cart.add');

Route::patch('/cart/item/{key}', [CartController::class, 'update'])
    ->name('cart.update');

Route::delete('/cart/item/{key}', [CartController::class, 'remove'])
    ->name('cart.remove');


Route::get('/wishlist', [AccountController::class, 'wishlist'])
    ->name('wishlist');

Route::post('/wishlist/{product}', [AccountController::class, 'toggle'])
    ->name('wishlist.toggle');


Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // Checkout dan pesanan
    Route::get('/checkout', [CartController::class, 'checkout'])
        ->name('checkout');

    Route::post('/checkout', [CartController::class, 'order'])
        ->name('checkout.order');

    Route::get('/checkout/destinations', [CartController::class, 'destinations'])
        ->middleware('throttle:60,1,t12')
        ->name('checkout.destinations');

    Route::get('/checkout/options', [CartController::class, 'options'])
        ->middleware('throttle:60,1,t13')
        ->name('checkout.options');

    Route::get('/orders', [AccountController::class, 'orders'])
        ->name('orders');

    Route::get('/orders/{order}', [AccountController::class, 'show'])
        ->name('orders.show');

    Route::post('/orders/{order}/pay', [\App\Http\Controllers\PaymentController::class, 'pay'])
        ->middleware('throttle:20,1,t9')
        ->name('orders.pay');

    Route::post('/orders/{order}/payment-status', [\App\Http\Controllers\PaymentController::class, 'status'])
        ->middleware('throttle:30,1,t10')
        ->name('orders.payment-status');

    // Ulasan produk
    Route::post('/products/{product}/review', [AccountController::class, 'review'])
        ->name('review')
        ->middleware('throttle:10,1,t11');

    // Profil akun
    Route::get('/account', [AccountController::class, 'profile'])
        ->name('account');

    Route::patch('/account', [AccountController::class, 'update'])
        ->name('account.update');


    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {

        Route::get('/', [AdminController::class, 'index'])->name('index');

        Route::get('/products', [AdminController::class, 'products'])->name('products');

        Route::get('/products/create', [AdminController::class, 'create'])->name('create');

        Route::post('/products', [AdminController::class, 'store'])->name('store');

        Route::get('/products/{product}/edit', [AdminController::class, 'edit'])->name('edit');

        Route::patch('/products/{product}', [AdminController::class, 'update'])->name('update');

        // Hapus foto produk (kembali ke gambar bawaan).
        Route::delete('/products/{product}/image', [AdminController::class, 'destroyImage'])->name('image.destroy');

        Route::get('/orders', [AdminController::class, 'orders'])->name('orders');

        Route::patch('/orders/{order}', [AdminController::class, 'orderUpdate'])->name('order.update');

        Route::post('/orders/{order}/tracking', [AdminController::class, 'trackingUpdate'])->name('order.tracking');

        // Saran lokasi dari RajaOngkir (JSON).
        Route::get('/zones', [AdminController::class, 'zones'])->name('zones');
    });
});