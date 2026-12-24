<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MyDayController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

// Public pages. Cashfree checks these before it approves the website.
Route::get('/', [PublicController::class, 'home'])->name('home');
foreach (['pricing' => 'pricing', 'contact' => 'contact', 'terms' => 'terms', 'privacy' => 'privacy', 'refund-policy' => 'refund'] as $path => $name) {
    Route::get("/$path", [PublicController::class, 'page'])->defaults('page', $name)->name($name);
}
Route::post('/webhooks/cashfree', [BillingController::class, 'webhook'])->name('webhooks.cashfree');

Route::middleware('guest')->group(function () {
    Route::get('/register', [PublicController::class, 'register'])->name('register');
    Route::post('/register', [PublicController::class, 'signUp'])->middleware('throttle:10,60');
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::view('/seller-login', 'login', ['seller' => true])->name('seller.login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/me', [PersonController::class, 'me'])->name('me');
    Route::post('/me/pin', [PersonController::class, 'savePin'])->middleware('throttle:10,5')->name('me.pin');
    Route::get('/paused', [BillingController::class, 'paused'])->name('paused');

    // The seller: companies, prices and payments. No access to any company's reports.
    Route::middleware('super')->prefix('seller')->group(function () {
        Route::get('/', [SellerController::class, 'index'])->name('seller');
        Route::post('/companies', [SellerController::class, 'store'])->name('seller.store');
        Route::get('/companies/{company}', [SellerController::class, 'show'])->name('seller.company');
        Route::post('/companies/{company}', [SellerController::class, 'update'])->name('seller.update');
        Route::post('/companies/{company}/extend', [SellerController::class, 'extend'])->name('seller.extend');
        Route::post('/companies/{company}/pin/{user}', [SellerController::class, 'resetPin'])->name('seller.pin');
        Route::get('/payments', [SellerController::class, 'payments'])->name('seller.payments');
        Route::get('/settings', [SellerController::class, 'settings'])->name('seller.settings');
        Route::post('/settings/price', [SellerController::class, 'savePrice'])->name('seller.price');
        Route::post('/settings/business', [SellerController::class, 'saveBusiness'])->name('seller.business');
        Route::post('/settings/gateway', [SellerController::class, 'saveGateway'])->middleware('throttle:20,10')->name('seller.gateway');
    });

    // Paying stays possible after a plan has ended.
    Route::middleware('admin')->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing');
        Route::post('/billing', [BillingController::class, 'checkout'])->middleware('throttle:10,1')->name('billing.checkout');
        Route::get('/billing/return', [BillingController::class, 'back'])->name('billing.return');
        Route::get('/billing/pay/{order}', [BillingController::class, 'pay'])->name('billing.pay');
        Route::post('/billing/test/{order}', [BillingController::class, 'testPay'])->name('billing.test');
    });
    Route::get('/receipts/{order}', [BillingController::class, 'receipt'])->name('receipt');

    Route::middleware('open')->group(function () {
        Route::get('/my-day', [MyDayController::class, 'show'])->name('my-day');
        Route::post('/my-day/send', [MyDayController::class, 'send'])->name('my-day.send');
        Route::post('/my-day/leave', [MyDayController::class, 'leave'])->name('my-day.leave');
        Route::get('/my-reports', [MyDayController::class, 'history'])->name('my-reports');

        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::post('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
        Route::get('/photos/{photo}/{size}', [TaskController::class, 'photo'])->whereIn('size', ['full', 'thumb'])->name('photo');
        Route::get('/alerts', [AlertController::class, 'index'])->name('alerts');
        Route::get('/alerts/new', [AlertController::class, 'fresh'])->name('alerts.new');
        Route::post('/alerts/device', [AlertController::class, 'device'])->middleware('throttle:20,1')->name('alerts.device');
        Route::post('/alerts/test', [AlertController::class, 'test'])->middleware('throttle:6,1')->name('alerts.test');
        Route::post('/reports/{report}/comments', [TeamController::class, 'comment'])->name('comment');

        Route::middleware('admin')->group(function () {
            Route::get('/team', [TeamController::class, 'day'])->name('team');
            Route::post('/alerts', [AlertController::class, 'send'])->middleware('throttle:30,1')->name('alerts.send');
            Route::get('/week', [TeamController::class, 'week'])->name('week');
            Route::get('/export', [TeamController::class, 'export'])->name('export');
            Route::post('/reports/{report}/seen', [TeamController::class, 'seen'])->name('seen');
            Route::get('/sites', [SiteController::class, 'index'])->name('sites');
            Route::post('/sites', [SiteController::class, 'store'])->name('sites.store');
            Route::get('/sites/{site}', [SiteController::class, 'show'])->name('site');
            Route::post('/sites/{site}', [SiteController::class, 'update'])->name('sites.update');
            Route::get('/people', [PersonController::class, 'index'])->name('people');
            Route::post('/people', [PersonController::class, 'store'])->name('people.store');
            Route::get('/people/{user}', [PersonController::class, 'show'])->name('person');
            Route::post('/people/{user}', [PersonController::class, 'update'])->name('people.update');
            Route::post('/people/{user}/pin', [PersonController::class, 'resetPin'])->name('people.pin');
            Route::get('/settings', [PersonController::class, 'settings'])->name('settings');
            Route::post('/settings', [PersonController::class, 'saveSettings']);
        });
    });
});
