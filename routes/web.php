<?php

use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

use App\Http\Controllers\About\AboutController;
use App\Http\Controllers\Account\MyAccountController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\StaffWelcomeController;
use App\Http\Controllers\Auth\VerifyAccountController;
use App\Http\Controllers\Blog\BlogCommentController;
use App\Http\Controllers\Blog\BlogController;
use App\Http\Controllers\Cart\CartController;
use App\Http\Controllers\Cart\CartRecoveryController;
use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Contact\ContactController;
use App\Http\Controllers\Frontend\BlogController as FrontBlogController;
use App\Http\Controllers\Frontend\PageController as FrontPageController;
use App\Http\Controllers\Home\HomeController;
use App\Http\Controllers\MoyasarPayment\MoyasarPaymentController;
use App\Http\Controllers\Newsletter\NewsletterController;
use App\Http\Controllers\Seo\SitemapController;
use App\Http\Controllers\Product\ProductController;
use App\Http\Controllers\Product\ReviewController;
use App\Http\Controllers\Shipping\AddressController;
use App\Http\Controllers\Shipping\OrderController;
use App\Http\Controllers\Shipping\ShippingController;
use App\Http\Controllers\Tracking\CustomerTrackingController;
use App\Http\Controllers\Wishlist\WishlistController;

Route::group([
    'prefix' => LaravelLocalization::setLocale(),
    // The storefront opens in English (APP_LOCALE); visitors switch to Arabic
    // from the header and every link keeps the language they chose.
    'middleware' => [
        'web',
        'localizationRedirect',
        'localeViewPath',
    ],
], function () {

    /*
    |--------------------------------------------------------------------------
    | Home
    |--------------------------------------------------------------------------
    */

    Route::get('/', [HomeController::class, 'index'])->name('home');

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::get('/register', function () {
        return view('auth.register');
    })->name('register');

    Route::post('/register', RegisterController::class)
        ->middleware(['guest', 'throttle:auth'])
        ->name('register.submit');

    Route::post('/login', [LoginController::class, 'login'])
        ->middleware(['guest', 'throttle:auth'])
        ->name('login.submit');

    Route::post('/logout', [LoginController::class, 'logout'])
        ->middleware(['auth', 'throttle:account'])
        ->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Password Reset
    |--------------------------------------------------------------------------
    */

    Route::get('/forgot-password', function () {
        return view('auth.forgot-password');
    })->name('forgot-password');

    Route::post('/forgot-password', ForgotPasswordController::class)
        ->middleware('throttle:auth')
        ->name('forgot-password.submit');

    Route::get('/reset-password/{token}', function ($token) {
        return view('auth.reset-password', compact('token'));
    })->name('password.reset');

    Route::post('/reset-password', ResetPasswordController::class)
        ->middleware('throttle:auth')
        ->name('password.update');

    // New team members choose their password from the invitation email.
    Route::get('/myaccount/email/confirm/{user}', [MyAccountController::class, 'confirmEmail'])
        ->middleware(['signed', 'throttle:auth'])
        ->whereNumber('user')
        ->name('myaccount.email.confirm');

    Route::get('/welcome/{user}', [StaffWelcomeController::class, 'show'])
        ->middleware('signed')
        ->whereNumber('user')
        ->name('staff.welcome');

    Route::post('/welcome/{user}', [StaffWelcomeController::class, 'store'])
        ->middleware(['signed', 'throttle:auth'])
        ->whereNumber('user');

    /*
    |--------------------------------------------------------------------------
    | Email Verification
    |--------------------------------------------------------------------------
    */

    Route::view('/verify-email/{email}', 'auth.verify-email')->name('email.verify');

    Route::post('/verify-email', VerifyAccountController::class)
        ->middleware('throttle:otp')
        ->name('email.verify.submit');

    /*
    |--------------------------------------------------------------------------
    | Google Auth
    |--------------------------------------------------------------------------
    */

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirectToGoogle'])
        ->middleware('throttle:oauth')
        ->name('google.redirect');

    Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])
        ->middleware('throttle:oauth')
        ->name('google.callback');

    /*
    |--------------------------------------------------------------------------
    | My Account
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth')->group(function () {
        Route::get('/myaccount', [MyAccountController::class, 'index'])->name('myaccount');

        Route::post('/myaccount/profile', [MyAccountController::class, 'updateProfile'])
            ->middleware('throttle:forms')
            ->name('myaccount.profile');

        Route::post('/myaccount/password', [MyAccountController::class, 'updatePassword'])
            ->middleware('throttle:password-change')
            ->name('myaccount.password');
    });

    /*
    |--------------------------------------------------------------------------
    | Products
    |--------------------------------------------------------------------------
    */

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');

    /*
    |--------------------------------------------------------------------------
    | Blog
    |--------------------------------------------------------------------------
    */

    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

    Route::post('/blog/{blog}/comment', [BlogCommentController::class, 'store'])
        ->middleware(['auth', 'throttle:forms'])
        ->name('blog.comment.store');

    // Route::get('/blog/{slug}', [FrontBlogController::class, 'show'])
    //     ->name('blog.show');

    /*
    |--------------------------------------------------------------------------
    | Static Pages
    |--------------------------------------------------------------------------
    */

    Route::get('/about', [AboutController::class, 'index'])->name('about.index');

    Route::get('/contact', [ContactController::class, 'index'])->name('contact.index');
    Route::post('/newsletter', [NewsletterController::class, 'store'])
        ->middleware('throttle:forms')
        ->name('newsletter.store');

    Route::post('/contact', [ContactController::class, 'store'])
        ->middleware('throttle:forms')
        ->name('contact.store');

    Route::get('/pages/{slug}', [FrontPageController::class, 'show'])
        ->name('frontend.pages.show');

    /*
    |--------------------------------------------------------------------------
    | Cart
    |--------------------------------------------------------------------------
    */

    // Open to guests: signing in is only required at checkout.
    Route::prefix('cart')->name('cart.')->group(function () {
        Route::get('/', [CartController::class, 'index'])->name('index');

        Route::post('/add', [CartController::class, 'add'])
            ->middleware('throttle:cart')
            ->name('add');

        Route::delete('/remove/{key}', [CartController::class, 'remove'])
            ->where('key', '.*')
            ->middleware('throttle:cart')
            ->name('remove');

        Route::post('/update', [CartController::class, 'update'])->middleware('throttle:cart')->name('update');
        Route::post('/clear', [CartController::class, 'clear'])->middleware('throttle:cart')->name('clear');

        Route::post('/coupon', [CartController::class, 'applyCoupon'])
            ->middleware('throttle:forms')
            ->name('coupon');

        Route::delete('/coupon/remove', [CartController::class, 'removeCoupon'])
            ->middleware('throttle:cart')
            ->name('coupon.remove');

        Route::post('/coupon/preview', [CartController::class, 'previewCoupon'])
            ->middleware('throttle:forms')
            ->name('coupon.preview');
    });

    // Old link of the side cart; the cart page itself is cart.index.
    Route::get('/cart/view', fn () => redirect()->route('cart.index', status: 301))->name('cart.view');

    Route::get('/cart/recover/{token}', [CartRecoveryController::class, 'recover'])
        ->name('cart.recover');

    /*
    |--------------------------------------------------------------------------
    | Checkout
    |--------------------------------------------------------------------------
    */

    // Checkout starts at the delivery step; guests are asked to sign in first.
    Route::get('/checkout', fn () => redirect()->route('shipping.index'))->name('checkout.index');

    /*
    |--------------------------------------------------------------------------
    | Reviews
    |--------------------------------------------------------------------------
    */

    Route::middleware(['auth', 'throttle:forms'])->post('/product/review/store', [ReviewController::class, 'store'])
        ->name('reviews.store');

    /*
    |--------------------------------------------------------------------------
    | Shipping
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth')->prefix('shipping')->name('shipping.')->group(function () {
        Route::get('/', [ShippingController::class, 'index'])->name('index');
        Route::middleware('throttle:cart')->group(function () {
            Route::post('/options', [ShippingController::class, 'shippingOptions'])->name('options');
            Route::post('/select-address', [ShippingController::class, 'selectAddress'])->name('select-address');
            Route::post('/select-method', [ShippingController::class, 'selectMethod'])->name('select-method');
        });

        Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::get('/addresses/create', [AddressController::class, 'create'])->name('addresses.create');
        Route::get('/addresses/{address}/edit', [AddressController::class, 'edit'])->name('addresses.edit');

        Route::middleware('throttle:account')->group(function () {
            Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
            Route::put('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
            Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
            Route::post('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');
        });

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');

        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
            ->middleware('throttle:account')
            ->name('orders.cancel');

        Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])
            ->name('orders.invoice');
    });

    /*
    |--------------------------------------------------------------------------
    | Wishlist
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth')->group(function () {
        Route::get('/wishlist', [WishlistController::class, 'index'])
            ->name('wishlist.index');

        Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])
            ->middleware('throttle:account')
            ->name('wishlist.toggle');

        Route::delete('/wishlist/{id}', [WishlistController::class, 'destroy'])
            ->middleware('throttle:account')
            ->name('wishlist.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Payment
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth')->group(function () {
        Route::post('/shipping/place-order', [CheckoutController::class, 'placeOrder'])
            ->middleware('throttle:checkout')
            ->name('shipping.place-order');

        Route::get('/checkout/payment/callback', [MoyasarPaymentController::class, 'callback'])
            ->name('checkout.payment.callback');

        Route::get('/checkout/payment/{order}', [MoyasarPaymentController::class, 'show'])
            ->whereNumber('order')
            ->name('checkout.payment');

        Route::get('/order/success/{order}', [MoyasarPaymentController::class, 'success'])
            ->whereNumber('order')
            ->name('order.success');
    });

    /*
    |--------------------------------------------------------------------------
    | Order Tracking
    |--------------------------------------------------------------------------
    */

    Route::get('/track-order', [CustomerTrackingController::class, 'searchForm'])
        ->name('tracking.search-form');

    Route::post('/track-order', [CustomerTrackingController::class, 'track'])
        ->middleware('throttle:forms')
        ->name('tracking.track');

    Route::get('/track-order/{orderNumber}', [CustomerTrackingController::class, 'show'])
        ->where('orderNumber', '[A-Za-z0-9\-]+')
        ->name('tracking.show');

    Route::get('/track-order/{orderNumber}/status', [CustomerTrackingController::class, 'status'])
        ->where('orderNumber', '[A-Za-z0-9\-]+')
        ->middleware('throttle:60,1')
        ->name('tracking.status');
});

/*
|--------------------------------------------------------------------------
| Non-localized Routes
|--------------------------------------------------------------------------
|
| Keep webhooks and third-party callbacks outside localization prefixes.
|
*/

Route::post('/webhooks/moyasar', [MoyasarPaymentController::class, 'webhook'])
    ->middleware('throttle:webhooks')
    ->name('webhooks.moyasar');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Generated so the Sitemap line always carries the real domain.
Route::get('/robots.txt', function () {
    $disallow = collect(['dashboard', 'cart', 'checkout', 'shipping', 'myaccount', 'order'])
        ->crossJoin(array_keys(\Mcamara\LaravelLocalization\Facades\LaravelLocalization::getSupportedLocales()))
        ->map(fn ($pair) => "Disallow: /{$pair[1]}/{$pair[0]}")
        ->push('Disallow: /webhooks/')
        ->implode("\n");

    $body = app()->environment('production')
        ? "User-agent: *\n{$disallow}\n\nSitemap: " . route('sitemap') . "\n"
        : "User-agent: *\nDisallow: /\n";

    return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');
