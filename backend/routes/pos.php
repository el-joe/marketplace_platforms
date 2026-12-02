<?php

use App\Http\Controllers\Pos\AuthController;
use App\Http\Controllers\Pos\CatalogController;
use App\Http\Controllers\Pos\CustomerController;
use App\Http\Controllers\Pos\SaleController;
use App\Http\Controllers\Pos\ShiftController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| M1-02 In-store cashier panel — pos.{APP_DOMAIN} (guard store_staff, tablet-first)
|--------------------------------------------------------------------------
*/

// routes/web.php already applies the `web` group to this file.
Route::group([], function () {
    Route::post('/locale/switch', function (Request $request) {
        $locale = $request->input('locale');
        abort_unless(in_array($locale, config('app.available_locales', ['ar', 'en'])), 422);
        $request->session()->put(['locale' => $locale, 'locale_override' => $locale, 'dir' => $locale === 'ar' ? 'rtl' : 'ltr']);

        return back();
    })->name('locale.switch');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.post');

    // Signed e-receipt link sent to the customer.
    Route::get('/r/{sale}', [SaleController::class, 'publicReceipt'])->middleware('signed')->name('receipt.public');

    Route::middleware('auth.pos')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/stores', [AuthController::class, 'selectStore'])->name('stores.select');
        Route::post('/stores', [AuthController::class, 'chooseStore'])->name('stores.choose');

        Route::get('/', [SaleController::class, 'screen'])->name('home');

        Route::get('/shift/open', [ShiftController::class, 'create'])->name('shift.create');
        Route::post('/shift/open', [ShiftController::class, 'store'])->name('shift.store');
        Route::get('/shift/close', [ShiftController::class, 'closeForm'])->name('shift.close-form');
        Route::post('/shift/close', [ShiftController::class, 'close'])->name('shift.close');
        Route::get('/shifts/{shift}/report', [ShiftController::class, 'report'])->name('shift.report');

        Route::prefix('customers')->name('customers.')->group(function () {
            Route::post('/lookup', [CustomerController::class, 'lookup'])->name('lookup');
            Route::post('/scan', [CustomerController::class, 'scan'])->middleware('throttle:30,1')->name('scan');
            Route::post('/enrol', [CustomerController::class, 'enrol'])->middleware('throttle:10,1')->name('enrol');
            Route::post('/otp', [CustomerController::class, 'sendOtp'])->middleware('throttle:10,1')->name('otp.send');
            Route::post('/otp/verify', [CustomerController::class, 'verifyOtp'])->middleware('throttle:20,1')->name('otp.verify');
            Route::post('/clear', [CustomerController::class, 'clear'])->name('clear');
        });

        Route::get('/catalog/scan', [CatalogController::class, 'scan'])->middleware('throttle:240,1')->name('catalog.scan');
        Route::get('/catalog/search', [CatalogController::class, 'search'])->middleware('throttle:120,1')->name('catalog.search');

        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
        Route::post('/sales/{sale}/send-receipt', [SaleController::class, 'sendReceipt'])->middleware('throttle:10,1')->name('sales.send-receipt');
        Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');
        Route::get('/sales/{sale}/refund', [SaleController::class, 'refundForm'])->name('sales.refund-form');
        Route::post('/sales/{sale}/refunds', [SaleController::class, 'refund'])->name('sales.refund');
    });
});
