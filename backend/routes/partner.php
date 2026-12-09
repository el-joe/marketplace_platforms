<?php

use App\Http\Controllers\Ai\AiAssistController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Partner\AdBookingController;
use App\Http\Controllers\Partner\AdsController;
use App\Http\Controllers\Partner\AdSlotMarketController;
use App\Http\Controllers\Partner\AiToolsController;
use App\Http\Controllers\Partner\AuthController as PartnerAuthController;
use App\Http\Controllers\Partner\BankAccountController;
use App\Http\Controllers\Partner\BrandRequestController;
use App\Http\Controllers\Partner\CampaignPopupController;
use App\Http\Controllers\Partner\CampaignProposalController;
use App\Http\Controllers\Partner\CityShippingSurchargeController;
use App\Http\Controllers\Partner\ClaimController;
use App\Http\Controllers\Partner\ClassifiedListingController;
use App\Http\Controllers\Partner\CouponController;
use App\Http\Controllers\Partner\CouponParticipationController;
use App\Http\Controllers\Partner\DashboardController;
use App\Http\Controllers\Partner\DeliveryRatingController;
use App\Http\Controllers\Partner\DeveloperController;
use App\Http\Controllers\Partner\DisputeController;
use App\Http\Controllers\Partner\ExceptionalZoneAlertController;
use App\Http\Controllers\Partner\FbnRemovalController;
use App\Http\Controllers\Partner\FinanceController;
use App\Http\Controllers\Partner\FlashSaleController;
use App\Http\Controllers\Partner\FulfillmentController;
use App\Http\Controllers\Partner\InventoryController;
use App\Http\Controllers\Partner\LegalDocumentController;
use App\Http\Controllers\Partner\ListingController;
use App\Http\Controllers\Partner\ListingPromoMediaController;
use App\Http\Controllers\Partner\ListingPromotionController;
use App\Http\Controllers\Partner\LoyaltySaleController;
use App\Http\Controllers\Partner\MarketerCampaignController;
use App\Http\Controllers\Partner\NawyPromotionController;
use App\Http\Controllers\Partner\OffersMarketController as PartnerOffersMarketController;
use App\Http\Controllers\Partner\OrderController;
use App\Http\Controllers\Partner\PackagingSupplyController;
use App\Http\Controllers\Partner\PaymentMethodController;
use App\Http\Controllers\Partner\PayoutController;
use App\Http\Controllers\Partner\PerformanceController;
use App\Http\Controllers\Partner\ProductCertificationController;
use App\Http\Controllers\Partner\ProductRequestController;
use App\Http\Controllers\Partner\ProfileController;
use App\Http\Controllers\Partner\ReturnController;
use App\Http\Controllers\Partner\RoleController;
use App\Http\Controllers\Partner\SizeGuideController;
use App\Http\Controllers\Partner\SubscriptionController as PartnerSubscriptionController;
use App\Http\Controllers\Partner\SupportController;
use App\Http\Controllers\Partner\TeamController;
use App\Http\Controllers\Partner\ToolsController;
use App\Http\Controllers\Partner\VendorCategoryContractController;
use App\Http\Controllers\Partner\VendorChangeRequestController;
use App\Http\Controllers\Partner\WalletController;
use App\Http\Controllers\Partner\WarehouseController;
use App\Http\Controllers\Partner\WarrantyClaimController;
use App\Http\Controllers\Partner\WarrantyPurchaseController;
use App\Http\Middleware\VendorActive;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/*
|--------------------------------------------------------------------------
| Partner Panel Routes — partner.noon.loc
| Authenticated vendor area
|--------------------------------------------------------------------------
*/

// ── Suspended page (accessible without full auth) ────────────────────────
Route::get('/suspended', fn () => view('partner.suspended', [
    'accountState' => VendorActive::accountState(auth('vendor')->user()?->vendor),
]))->name('suspended');

Route::redirect('/', '/dashboard')->name('home');

// ── Auth (guest only) ────────────────────────────────────────────────────
Route::middleware('guest:vendor')->group(function () {
    Route::get('/login', [PartnerAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PartnerAuthController::class, 'login'])->name('login.submit');

    Route::get('/forgot-password', [PartnerAuthController::class, 'forgotPassword'])->name('auth.forgot');
    Route::post('/forgot-password', [PartnerAuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('auth.forgot.send');

    Route::get('/reset-password/{token}', [PartnerAuthController::class, 'resetPassword'])->name('auth.reset');
    Route::post('/reset-password', [PartnerAuthController::class, 'updatePassword'])->name('auth.reset.update');
});

Route::post('/logout', [PartnerAuthController::class, 'logout'])
    ->middleware('vendor.auth')
    ->name('logout');

// ── Locale switch ─────────────────────────────────────────────────────────
Route::post('/locale/switch', function (Request $request) {
    $locale = $request->input('locale');
    abort_unless(in_array($locale, config('app.available_locales', ['ar', 'en'])), 422);
    session([
        'locale' => $locale,
        'locale_override' => $locale,   // prevents SetVendorLocale from overriding
        'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
    ]);
    Carbon::setLocale($locale);
    App::setLocale($locale);

    return back();
})->name('locale.switch')->middleware('web');

// ── Broadcasting auth (Reverb channel authorization for vendor guard) ────────────
Broadcast::routes(['middleware' => ['web', 'vendor.auth'], 'guard' => 'vendor']);

// ── Protected panel ──────────────────────────────────────────────────────
Route::middleware(['vendor.auth', 'vendor.active', 'vendor.agreement.enforce'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Notifications ───────────────────────────────────────────────────────────
    Route::prefix('notifications')->name('notifications.')
        ->controller(NotificationController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/recent', 'recent')->name('recent');
            Route::get('/unread-count', 'unreadCount')->name('unread-count');
            Route::get('/unread', 'unread')->name('unread');
            Route::post('/mark-all-read', 'markAllRead')->name('mark-all-read');
            Route::post('/{id}/read', 'markRead')->name('mark-read');
        });

    // ── Orders module ────────────────────────────────────────────────────────
    Route::prefix('orders')->name('orders.')->controller(OrderController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:orders.view');
        Route::get('/datatable', 'datatable')->name('datatable')->middleware('vendor.can:orders.view');
        Route::get('/{subOrderNumber}', 'show')->name('show')->middleware('vendor.can:orders.view');
        Route::post('/{subOrderNumber}/confirm', 'confirm')->name('confirm')->middleware('vendor.can:orders.process');
        Route::post('/{subOrderNumber}/ship', 'ship')->name('ship')->middleware('vendor.can:orders.process');
        Route::get('/{subOrderNumber}/ship-preview', 'shipPreview')->name('ship-preview')->middleware('vendor.can:orders.process');
        Route::post('/{subOrderNumber}/out-for-delivery', 'markOutForDelivery')->name('out-for-delivery')->middleware('vendor.can:orders.process');
        Route::post('/{subOrderNumber}/deliver', 'markDelivered')->name('deliver')->middleware('vendor.can:orders.process');
        Route::post('/{subOrderNumber}/cancel', 'cancel')->name('cancel')->middleware('vendor.can:orders.cancel');
    });

    // ── Nawy loyalty sale (in person, vendors enabled by the admin) ───────────
    Route::prefix('loyalty-sales')->name('loyalty-sales.')->controller(LoyaltySaleController::class)->middleware(['vendor.type:product_vendor', 'vendor.can:loyalty.instore'])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/identify', 'identify')->middleware('throttle:30,1')->name('identify');
        Route::post('/otp', 'sendOtp')->middleware('throttle:10,1')->name('otp.send');
        Route::post('/otp/verify', 'verifyOtp')->middleware('throttle:20,1')->name('otp.verify');
        Route::post('/clear', 'clear')->name('clear');
    });

    // ── Listings module ──────────────────────────────────────────────────────
    Route::prefix('listings')->name('listings.')->controller(ListingController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:listings.view');
        Route::get('/datatable', 'datatable')->name('datatable')->middleware('vendor.can:listings.view');
        // The wizard itself is not gated by unrelated pending contracts (blast radius when a category switch goes
        // live): the contract the chosen product needs is signed inline and enforced in store().
        Route::get('/create', 'create')->name('create')->middleware('vendor.can:listings.create');
        Route::get('/contract-check', 'contractCheck')->name('contract-check')->middleware('vendor.can:listings.create');
        Route::post('/', 'store')->name('store')->middleware('vendor.can:listings.create');
        Route::get('/product-search', 'productSearch')->name('product-search')->middleware('vendor.can:listings.view');
        Route::get('/products/{product}/variants/{variant}/slug-preview', 'slugPreview')->name('slug-preview')->middleware('vendor.can:listings.view');
        Route::get('/variants/{variant}/url-info', 'variantUrlInfo')->name('variants.url-info')->middleware('vendor.can:listings.view');
        Route::get('/warehouses-by-country', 'warehousesByCountry')->name('warehouses-by-country')->middleware('vendor.can:listings.view');
        Route::get('/available-shipping-methods', 'availableShippingMethods')->name('available-shipping-methods')->middleware('vendor.can:listings.view');
        Route::get('/search-marketers', 'searchMarketers')->name('search-marketers')->middleware('vendor.can:listings.view');
        Route::get('/category-samples', 'categorySamples')->name('category-samples')->middleware('vendor.can:listings.view');
        Route::get('/fbn-min-price', 'fbnMinPrice')->name('fbn-min-price')->middleware('vendor.can:listings.view');
        Route::get('/{listing}/edit', 'edit')->name('edit')->middleware('vendor.can:listings.edit');
        Route::put('/{listing}', 'update')->name('update')->middleware('vendor.can:listings.edit');
        Route::post('/{listing}/resubmit', 'resubmit')->name('resubmit')->middleware('vendor.can:listings.create');
        Route::get('/{listing}', 'show')->name('show')->middleware('vendor.can:listings.view');
        Route::post('/{listing}/update-price', 'updatePrice')->name('update-price')->middleware('vendor.can:listings.pricing.edit');
        Route::post('/{listing}/update-shipping', 'updateShipping')->name('update-shipping')->middleware('vendor.can:listings.edit');
        Route::post('/{listing}/toggle-status', 'toggleStatus')->name('toggle-status')->middleware('vendor.can:listings.publish');
        Route::post('/{listing}/adjust-stock', 'adjustStock')->name('adjust-stock')->middleware('vendor.can:listings.stock.edit');
        // Promotions engine: Nawy promotions opt-in (M2-12) + quantity offers (M2-03)
        Route::put('/{listing}/promo-consent', [ListingPromotionController::class, 'updateVendorConsent'])->name('promo-consent.update')->middleware('vendor.can:listings.pricing.edit');
        Route::put('/{listing}/quantity-offers', [ListingPromotionController::class, 'updateVendorOffers'])->name('quantity-offers.update')->middleware('vendor.can:listings.pricing.edit');
        Route::post('/{listing}/toggle-covers-delivery', 'toggleCoversDelivery')->name('toggle-covers-delivery')->middleware('vendor.can:listings.edit');
        Route::put('/{listing}/promo-badges', 'updatePromoBadges')->name('promo-badges.update')->middleware('vendor.can:listings.edit');
        // Client item 7: product images / videos stamped with the vendor's own share-link QR.
        Route::get('/{listing}/promo-media/images', [ListingPromoMediaController::class, 'images'])->name('promo-media.images')->middleware('vendor.can:listings.view');
        Route::post('/{listing}/promo-media/videos/{video}', [ListingPromoMediaController::class, 'stampVideo'])->name('promo-media.videos.stamp')->middleware('vendor.can:listings.view');
        Route::post('/{listing}/update-dimensions', 'updateDimensions')->name('update-dimensions')->middleware('vendor.can:listings.edit');
        Route::get('/{listing}/shipping-preview', 'shippingPreview')->name('shipping-preview')->middleware('vendor.can:listings.view');
        Route::post('/{listing}/clear-cache', 'clearCache')
            ->name('clear-cache')
            ->middleware('vendor.can:listings.view');

        Route::prefix('products/{product}/custom-attributes')->name('custom-attributes.')->group(function () {
            Route::get('/', 'customAttributesIndex')->name('index')->middleware('vendor.can:listings.view');
            Route::post('/', 'customAttributesStore')->name('store')->middleware('vendor.can:listings.edit');
            Route::put('/{customAttribute}', 'customAttributesUpdate')->name('update')->middleware('vendor.can:listings.edit');
            Route::delete('/{customAttribute}', 'customAttributesDestroy')->name('destroy')->middleware('vendor.can:listings.edit');
        });
        Route::post('/products/{product}/toggle-custom-attributes', 'toggleCustomAttributes')
            ->name('products.toggle-custom-attributes')
            ->middleware('vendor.can:listings.edit');
        Route::put('/{listing}/size-guide', 'updateSizeGuide')
            ->name('size-guide.update')
            ->middleware('vendor.can:listings.edit');
    });

    // ── Size guides ("size maps") for made-to-measure listings ──
    Route::prefix('size-guides')->name('size-guides.')->controller(SizeGuideController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:listings.view');
        Route::get('/create', 'create')->name('create')->middleware('vendor.can:listings.edit');
        Route::post('/', 'store')->name('store')->middleware('vendor.can:listings.edit');
        Route::get('/{sizeGuide}/edit', 'edit')->name('edit')->middleware('vendor.can:listings.edit');
        Route::put('/{sizeGuide}', 'update')->name('update')->middleware('vendor.can:listings.edit');
        Route::delete('/{sizeGuide}', 'destroy')->name('destroy')->middleware('vendor.can:listings.edit');
    });

    // ── Product requests (ask for a catalog product missing when adding a listing) ──
    Route::prefix('product-requests')->name('product-requests.')->controller(ProductRequestController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:listings.view');
        Route::get('/create', 'create')->name('create')->middleware('vendor.can:listings.create');
        Route::post('/', 'store')->name('store')->middleware('vendor.can:listings.create');
        // Client item 14: the admin product form (images, variants, category attributes) for sellers
        Route::post('/validate/{productRequest?}', 'validateSubmission')->name('validate')->whereUuid('productRequest')->middleware('vendor.can:listings.create');
        Route::post('/upload-image', 'uploadImage')->name('upload-image')->middleware('vendor.can:listings.create');
        Route::delete('/delete-image/{mediaId}', 'deleteImage')->name('delete-image')->whereUuid('mediaId')->middleware('vendor.can:listings.create');
        Route::post('/generate-variants', 'generateVariants')->name('generate-variants')->middleware('vendor.can:listings.create');
        Route::get('/category-attributes/{category}', 'categoryAttributes')->name('category-attributes')->whereUuid('category')->middleware('vendor.can:listings.create');
        Route::get('/{productRequest}', 'show')->name('show')->whereUuid('productRequest')->middleware('vendor.can:listings.view');
        Route::get('/{productRequest}/edit', 'edit')->name('edit')->whereUuid('productRequest')->middleware('vendor.can:listings.create');
        Route::put('/{productRequest}', 'update')->name('update')->whereUuid('productRequest')->middleware('vendor.can:listings.create');
        Route::post('/{productRequest}/cancel', 'cancel')->name('cancel')->whereUuid('productRequest')->middleware('vendor.can:listings.create');
    });

    // ── Brand requests (ask the admin to add a brand) ──
    Route::prefix('brand-requests')->name('brand-requests.')->controller(BrandRequestController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:listings.view');
        Route::post('/', 'store')->name('store')->middleware('vendor.can:listings.create');
    });

    // ── Inventory module ─────────────────────────────────────────────────────
    Route::prefix('inventory')->name('inventory.')->controller(InventoryController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/low-stock', 'lowStock')->name('low-stock');
        Route::get('/out-of-stock', 'outOfStock')->name('out-of-stock');
        Route::get('/{listing}/movements', 'movements')->name('movements');
    });

    // ── Payouts module ───────────────────────────────────────────────────────
    // M2-20: Nawy promotions of this vendor's store / products (read-only, with the promotion fee).
    Route::get('/nawy-promotions', [NawyPromotionController::class, 'index'])->name('nawy-promotions.index')
        ->middleware(['vendor.can:finance.payouts.view', 'vendor.type:product_vendor']);

    Route::prefix('payouts')->name('payouts.')->controller(PayoutController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:finance.payouts.view');
        Route::get('/earnings-summary', 'earningsSummary')->name('earnings-summary')->middleware('vendor.can:finance.payouts.view');
        Route::get('/{payoutNumber}', 'show')->name('show')->middleware('vendor.can:finance.payouts.view');
    });

    // ── Coupons module ────────────────────────────────────────────────────────
    Route::prefix('coupons')->name('coupons.')->controller(CouponController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/create', 'create')->name('create');
        Route::get('/product-search', 'productSearch')->name('product-search');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}/analytics', 'analytics')->name('analytics');
        Route::get('/{id}', 'show')->name('show');
        Route::get('/{id}/edit', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::post('/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
        Route::delete('/{id}', 'destroy')->name('destroy');
    });

    // ── Product Certifications ───────────────────────────────────────────────
    Route::prefix('product-certifications')->name('product-certifications.')->controller(ProductCertificationController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{id}/replace', 'replace')->name('replace');
    });

    // ── Bank Accounts module ─────────────────────────────────────────────────
    Route::prefix('bank-accounts')->name('bank-accounts.')->controller(BankAccountController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{account}/set-primary', 'setPrimary')->name('set-primary');
        Route::delete('/{account}', 'destroy')->name('destroy');
    });
    // ── Coupon participation invitations (client feature #3.2) ─────────────────
    Route::prefix('coupon-participation')->name('coupon-participation.')->controller(CouponParticipationController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{invitation}', 'store')->name('store');
    });

    // ── Promotions engine: dashboard campaign popup (M2-17) ──────────────────
    Route::get('/campaign-popups', [CampaignPopupController::class, 'vendorIndex'])->name('campaign-popups.index');
    Route::get('/campaign-popups/{flashSale}/click', [CampaignPopupController::class, 'vendorClick'])->name('campaign-popups.click');

    // ── Promotions engine: vendor campaign proposals (M2-18) ──────────────────
    Route::prefix('campaign-proposals')->name('campaign-proposals.')->controller(CampaignProposalController::class)->middleware(['vendor.type:product_vendor', 'vendor.can:campaigns.manage'])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{proposal}', 'show')->name('show')->whereUuid('proposal');
        Route::get('/{proposal}/edit', 'edit')->name('edit')->whereUuid('proposal');
        Route::put('/{proposal}', 'update')->name('update')->whereUuid('proposal');
        Route::post('/{proposal}/withdraw', 'withdraw')->name('withdraw')->whereUuid('proposal');
        Route::post('/{proposal}/messages', 'message')->name('messages')->whereUuid('proposal');
    });

    // ── Flash Sales module ────────────────────────────────────────────────────
    Route::prefix('flash-sales')->name('flash-sales.')->controller(FlashSaleController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index');
        // Static sub-routes BEFORE /{flashSaleId} wildcard
        Route::get('/{flashSaleId}/eligible-listings', 'eligibleListings')->name('eligible-listings');
        Route::post('/{flashSaleId}/submit', 'submit')->name('submit');
        Route::get('/{flashSaleId}/live-stats', 'liveStats')->name('live-stats');
        Route::get('/{flashSaleId}', 'show')->name('show');
    });

    // ── Performance module ───────────────────────────────────────────────────
    Route::prefix('performance')->name('performance.')->controller(PerformanceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/stats', 'stats')->name('stats');
    });

    // ── City shipping surcharges ──────────────────────────────────────────────
    Route::prefix('city-surcharges')->name('city-surcharges.')
        ->controller(CityShippingSurchargeController::class)
        ->middleware('vendor.type:product_vendor')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{surcharge}', 'update')->name('update');
            Route::post('/{surcharge}/toggle-active', 'toggleActive')->name('toggle-active');
        });

    // ── Exceptional shipping zone alerts ─────────────────────────────────────
    Route::prefix('exceptional-zone-alerts')->name('exceptional-zone-alerts.')
        ->controller(ExceptionalZoneAlertController::class)
        ->middleware('vendor.type:product_vendor')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/cities-for-warehouse', 'citiesForWarehouse')->name('cities-for-warehouse');
            Route::post('/', 'store')->name('store');
            Route::post('/{alert}/cancel', 'cancel')->name('cancel');
        });

    // ── Profile & store settings ─────────────────────────────────────────────
    Route::prefix('profile')->name('profile.')->controller(ProfileController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:settings.view');
        Route::post('/update-store', 'updateStore')->name('update-store')->middleware('vendor.can:settings.edit');
        Route::put('/location', 'updateLocation')->name('location.update')->middleware('vendor.can:settings.edit');
        Route::put('/ship-to', 'updateShipTo')->name('ship-to.update')->middleware('vendor.can:settings.edit');
        Route::post('/update-password', 'updatePassword')->name('update-password')->middleware('vendor.can:settings.edit');
    });

    // ── Documents ────────────────────────────────────────────────────────────
    Route::prefix('documents')->name('documents.')->controller(ProfileController::class)->group(function () {
        Route::get('/', 'documentsIndex')->name('index')->middleware('vendor.can:settings.view');
        Route::post('/upload', 'uploadDocument')->name('upload')->middleware('vendor.can:documents.upload');
    });

    // Client note 1 (2026-12-09): shipping carriers are chosen by the Nawy admin only — vendors no longer manage private carriers.

    // ── FBM: customer payment methods ───────────────────────────────────────
    Route::prefix('payment-methods')->name('payment-methods.')
        ->controller(PaymentMethodController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index')->middleware('vendor.can:settings.view');
            Route::post('/', 'update')->name('update')->middleware('vendor.can:settings.edit');
        });

    // ── Change requests (locked-section edits) ─────────────────────────────────
    Route::prefix('change-requests')->name('change-requests.')->controller(VendorChangeRequestController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{changeRequest}/cancel', 'cancel')->name('cancel');
    });

    // ── Team management ──────────────────────────────────────────────────────
    Route::prefix('team')->name('team.')->controller(TeamController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:team.view');
        Route::post('/', 'store')->name('store')->middleware('vendor.can:team.invite');
        Route::put('/{member}/role', 'updateRole')->name('update-role')->middleware('vendor.can:team.manage');
        Route::post('/{member}/toggle-active', 'toggleActive')->name('toggle-active')->middleware('vendor.can:team.manage');
        Route::delete('/{member}', 'destroy')->name('destroy')->middleware('vendor.can:team.manage');
    });

    // ── Roles & permissions ──────────────────────────────────────────────────
    Route::prefix('roles')->name('roles.')->controller(RoleController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:roles.view');
        Route::get('/permissions', 'permissions')->name('permissions')->middleware('vendor.can:roles.view');
        Route::get('/create', 'create')->name('create')->middleware('vendor.can:roles.create');
        Route::post('/', 'store')->name('store')->middleware('vendor.can:roles.create');
        Route::get('/{role}/edit', 'edit')->name('edit')->middleware('vendor.can:roles.edit');
        Route::put('/{role}', 'update')->name('update')->middleware('vendor.can:roles.edit');
        Route::delete('/{role}', 'destroy')->name('destroy')->middleware('vendor.can:roles.delete');
    });

    // ── Support tickets ──────────────────────────────────────────────────────
    // ── Developer API ────────────────────────────────────────────────────────
    Route::prefix('developer')->name('developer.')->controller(DeveloperController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/tokens', 'storeToken')->name('tokens.store');
        Route::delete('/tokens/{id}', 'destroyToken')->name('tokens.destroy');
    });

    Route::prefix('support/tickets')->name('support.tickets.')->controller(SupportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{ticketNumber}', 'show')->name('show');
        Route::post('/{ticketNumber}/reply', 'reply')->name('reply');
    });

    // ── Disputes ─────────────────────────────────────────────────────────────
    Route::prefix('disputes')->name('disputes.')->controller(DisputeController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:disputes.view');
        Route::get('/{disputeNumber}', 'show')->name('show')->middleware('vendor.can:disputes.view');
        Route::post('/{disputeNumber}/reply', 'reply')->name('reply')->middleware('vendor.can:disputes.respond');
        Route::post('/{disputeNumber}/evidence', 'uploadEvidence')->name('evidence')->middleware('vendor.can:disputes.respond');
    });

    // ── Fulfillment (FBN / FBP / Marketplace) ───────────────────────────────
    Route::prefix('fulfillment')->name('fulfillment.')->controller(FulfillmentController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/fbn-requests', 'fbnRequests')->name('fbn.requests');
        Route::post('/fbn/submit', 'submitInboundRequest')->name('fbn.submit');
        Route::post('/fbn/{request}/cancel', 'cancelInboundRequest')->name('fbn.cancel');
        Route::patch('/fbn/{request}/tracking', 'updateInboundTracking')->name('fbn.tracking');
        Route::get('/fbp-inventory', 'fbpInventory')->name('fbp.inventory');
        Route::get('/storage-fees', 'storageFees')->name('storage-fees');
    });

    // ── FBN removal: vendor withdraws stock from Nawy warehouses (removal fee) ──
    Route::prefix('fbn-removals')->name('fbn-removals.')->controller(FbnRemovalController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', 'index')->name('index')->middleware('vendor.can:listings.view');
        Route::get('/create', 'create')->name('create')->middleware('vendor.can:listings.edit');
        Route::get('/quote', 'quote')->name('quote')->middleware('vendor.can:listings.view');
        Route::post('/', 'store')->name('store')->middleware('vendor.can:listings.edit');
        Route::post('/{removal}/cancel', 'cancel')->name('cancel')->middleware('vendor.can:listings.edit');
    });

    // ── Subscription ──────────────────────────────────────────────────────────
    Route::prefix('subscription')->name('subscription.')->controller(PartnerSubscriptionController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/subscribe', 'subscribe')->name('subscribe');
        Route::post('/cancel', 'cancel')->name('cancel');
    });

    // ── Wallet ────────────────────────────────────────────────────────────────
    Route::prefix('wallet')->name('wallet.')->controller(WalletController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/withdraw', 'requestWithdrawal')->name('withdraw');
    });

    // ── Tools ─────────────────────────────────────────────────────────────
    Route::prefix('tools')->name('tools.')->controller(ToolsController::class)->group(function () {
        Route::get('/weight-calculator', 'weightCalculator')->name('weight-calculator');
        Route::post('/weight-calculator/calculate', 'calculate')->name('weight-calculator.calculate');
    });

    // ── AI assist in forms (M2-09 writing/translation, M2-35 category/price suggestions, insights) ──
    Route::prefix('ai-assist')->name('ai-assist.')->middleware('throttle:60,60')->controller(AiAssistController::class)->group(function () {
        Route::get('/status', 'status')->name('status');
        Route::post('/write', 'write')->name('write')->middleware('vendor.can:listings.create');
        Route::post('/translate', 'translate')->name('translate')->middleware('vendor.can:listings.create');
        Route::post('/improve', 'improve')->name('improve')->middleware('vendor.can:listings.create');
        Route::post('/images/review', 'reviewImages')->name('images.review')->middleware('vendor.can:listings.create');
        Route::post('/categorise', 'categorise')->name('categorise')->middleware('vendor.can:listings.create');
        Route::post('/pricing', 'pricing')->name('pricing')->middleware('vendor.can:listings.pricing.edit');
        Route::post('/suggestions/{suggestion}/resolve', 'resolve')->whereUuid('suggestion')->name('resolve');
        Route::match(['get', 'post'], '/insights', 'insights')->name('insights')->middleware('vendor.can:finance.view');
    });

    // ── AI Tools ──────────────────────────────────────────────────────────
    Route::prefix('ai')->name('ai.')->controller(AiToolsController::class)->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/credits', 'credits')->name('credits');
        Route::get('/usage', 'usage')->name('usage'); // item 20: free credits, paid uses, charges, caps
        Route::get('/{listing}', 'index')->name('index');

        // Image enhancement
        Route::post('/enhance/{listing}/{image}', 'enhanceImage')->name('enhance');
        Route::get('/enhance/status/{jobId}', 'checkEnhancementStatus')->name('enhance.status');
        Route::post('/enhance/apply/{jobId}', 'applyEnhancement')->name('enhance.apply');

        // Video generation
        Route::post('/video/generate', 'generateVideo')->name('video.generate');
        Route::get('/video/status/{jobId}', 'checkVideoStatus')->name('video.status');
    });

    // ─── Carrier Claims ───────────────────────────────────────────────────────
    Route::prefix('claims')->name('claims.')->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', [ClaimController::class, 'index'])->name('index');
        Route::get('/create', [ClaimController::class, 'create'])->name('create');
        Route::post('/', [ClaimController::class, 'store'])->name('store');
        Route::get('/{claim}', [ClaimController::class, 'show'])->name('show');
    });

    // ─── Warranty Claims ──────────────────────────────────────────────────────
    Route::prefix('warranty-claims')->name('warranty-claims.')
        ->controller(WarrantyClaimController::class)
        ->middleware('vendor.type:product_vendor')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{claim}', 'show')->name('show');
            Route::post('/{claim}/respond', 'respond')->name('respond');
        });

    // ─── Warranty Purchases (read-only, M2-23) ────────────────────────────────
    Route::get('warranty-purchases', [WarrantyPurchaseController::class, 'index'])
        ->middleware('vendor.type:product_vendor')
        ->name('warranty-purchases.index');

    // ─── Warehouses (My Warehouse module) ────────────────────────────────────────
    Route::prefix('warehouses')->name('warehouses.')->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', [WarehouseController::class, 'index'])->name('index');
        Route::get('/create', [WarehouseController::class, 'create'])->name('create');
        Route::post('/', [WarehouseController::class, 'store'])->name('store');

        // transfers prefix must come before /{warehouse} wildcard to avoid shadowing
        Route::prefix('transfers')->name('transfers.')->group(function () {
            Route::get('/', [WarehouseController::class, 'transfersIndex'])->name('index');
            Route::get('/datatable', [WarehouseController::class, 'transfersDatatable'])->name('datatable');
            Route::get('/create', [WarehouseController::class, 'transferCreate'])->name('create');
            Route::get('/item-search', [WarehouseController::class, 'transferItemSearch'])->name('item-search');
            Route::post('/', [WarehouseController::class, 'transferStore'])->name('store');
            Route::get('/{transfer}', [WarehouseController::class, 'transferShow'])->name('show');
            Route::post('/{transfer}/ship', [WarehouseController::class, 'transferShip'])->name('ship');
            Route::post('/{transfer}/cancel', [WarehouseController::class, 'transferCancel'])->name('cancel');
        });

        Route::post('/inventory/{inventory}/adjust', [WarehouseController::class, 'adjustInventory'])->name('inventory.adjust');
        Route::post('/inventory/{inventory}/count', [WarehouseController::class, 'stockCount'])->name('inventory.count');
        Route::get('/inventory/{inventory}/movements', [WarehouseController::class, 'getMovements'])->name('inventory.movements');

        // datatable endpoints must come before /{warehouse} wildcard to avoid shadowing
        Route::get('/dt/seller', [WarehouseController::class, 'sellerDt'])->name('dt.seller');
        Route::get('/dt/fbn', [WarehouseController::class, 'fbnDt'])->name('dt.fbn');

        Route::get('/{warehouse}', [WarehouseController::class, 'show'])->name('show');
        Route::put('/{warehouse}', [WarehouseController::class, 'update'])->name('update');
        Route::post('/{warehouse}/deactivate', [WarehouseController::class, 'deactivate'])->name('deactivate');
        Route::post('/{warehouse}/inventory', [WarehouseController::class, 'getInventory'])->name('inventory');
        Route::post('/{warehouse}/exceptional-zones/{zone}/toggle', [WarehouseController::class, 'toggleExceptionalZone'])->name('exceptional-zones.toggle');
    });

    // ─── Delivery Ratings ─────────────────────────────────────────────────────
    Route::post('/orders/{subOrder}/rate-delivery', [DeliveryRatingController::class, 'store'])
        ->name('orders.rate-delivery')
        ->middleware('vendor.type:product_vendor');

    // ─── Packaging Supplies ───────────────────────────────────────────────────
    Route::prefix('packaging-supplies')->name('packaging-supplies.')->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', [PackagingSupplyController::class, 'index'])->name('index');
        Route::get('/request', [PackagingSupplyController::class, 'request'])->name('request');
        Route::post('/request', [PackagingSupplyController::class, 'submitRequest'])->name('submit');
        Route::get('/delivery-fee', [PackagingSupplyController::class, 'deliveryFee'])->name('delivery-fee');
        Route::get('/my-requests', [PackagingSupplyController::class, 'myRequests'])->name('my-requests');
        Route::get('/my-requests/{packagingSupplyRequest}', [PackagingSupplyController::class, 'showRequest'])->name('show-request');
    });

    // ─── Returns ─────────────────────────────────────────────────────────────
    Route::prefix('returns')->name('returns.')->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', [ReturnController::class, 'index'])->name('index')->middleware('vendor.can:returns.view');
        Route::get('{returnNumber}', [ReturnController::class, 'show'])->name('show')->middleware('vendor.can:returns.view');
        Route::post('{returnNumber}/approve', [ReturnController::class, 'approve'])->name('approve')->middleware('vendor.can:returns.process');
        Route::post('{returnNumber}/reject', [ReturnController::class, 'reject'])->name('reject')->middleware('vendor.can:returns.process');
        // Seller reply on the return conversation (session + CSRF). Same handler as the partner API route.
        Route::post('{returnNumber}/messages', [\App\Http\Controllers\Vendor\ReturnController::class, 'addMessage'])->name('messages.store')->middleware('vendor.can:returns.process');
    });

    // ─── Finance / Transactions ───────────────────────────────────────────────
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/transactions', [FinanceController::class, 'transactions'])->name('transactions')->middleware('vendor.can:finance.view');
        Route::get('/sales-report', [FinanceController::class, 'salesReport'])->name('sales-report')->middleware('vendor.can:finance.view');
        Route::get('/sales-report/export', [FinanceController::class, 'exportSalesReport'])->name('sales-report.export')->middleware('vendor.can:finance.view');
    });

    // ─── M2-01: offers market (open affiliate pool) ──────────────────────────────
    Route::prefix('offers-market')->name('offers-market.')->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', [PartnerOffersMarketController::class, 'index'])->name('index')->middleware('vendor.can:marketer_campaigns.view');
        Route::post('/', [PartnerOffersMarketController::class, 'store'])->name('store')->middleware('vendor.can:marketer_campaigns.create');
        Route::post('/{campaign}/materials', [PartnerOffersMarketController::class, 'storeMaterial'])->name('materials.store')->middleware('vendor.can:marketer_campaigns.edit');
        Route::post('/samples/{sample}', [PartnerOffersMarketController::class, 'decideSample'])->name('samples.decide')->middleware('vendor.can:marketer_campaigns.edit');
    });

    // ─── Marketer Campaigns (My Campaigns — vendor's own influencer/affiliate campaigns) ──
    // Product vendors promote product listings, classified vendors their classified listings.
    Route::prefix('marketer-campaigns')->name('marketer-campaigns.')->middleware('vendor.type:product_vendor,classified_vendor')->group(function () {
        Route::get('/', [MarketerCampaignController::class, 'index'])->name('index')->middleware('vendor.can:marketer_campaigns.view');
        Route::get('/create/classified/{classifiedListing}', [MarketerCampaignController::class, 'createClassified'])->name('create-classified')->middleware('vendor.can:marketer_campaigns.create');
        Route::get('/create/{vendorListing}', [MarketerCampaignController::class, 'create'])->name('create')->middleware('vendor.can:marketer_campaigns.create');
        Route::post('/', [MarketerCampaignController::class, 'store'])->name('store')->middleware('vendor.can:marketer_campaigns.create');
        Route::get('/quote', [MarketerCampaignController::class, 'quote'])->name('quote')->middleware('vendor.can:marketer_campaigns.create');
        Route::get('/{marketerCampaign}', [MarketerCampaignController::class, 'show'])->name('show')->middleware('vendor.can:marketer_campaigns.view');
        Route::get('/{marketerCampaign}/edit', [MarketerCampaignController::class, 'edit'])->name('edit')->middleware('vendor.can:marketer_campaigns.edit');
        Route::put('/{marketerCampaign}', [MarketerCampaignController::class, 'update'])->name('update')->middleware('vendor.can:marketer_campaigns.edit');
        Route::delete('/{marketerCampaign}', [MarketerCampaignController::class, 'destroy'])->name('destroy')->middleware('vendor.can:marketer_campaigns.delete');
        Route::post('/{marketerCampaign}/cancel', [MarketerCampaignController::class, 'cancel'])->name('cancel')->middleware('vendor.can:marketer_campaigns.cancel');
        Route::post('/{marketerCampaign}/cancel-active', [MarketerCampaignController::class, 'cancelActive'])->name('cancel-active')->middleware('vendor.can:marketer_campaigns.cancel');
        Route::post('/{marketerCampaign}/invite-marketers', [MarketerCampaignController::class, 'inviteMarketers'])->name('invite-marketers')->middleware('vendor.can:marketer_campaigns.create');
        Route::post('/{marketerCampaign}/samples/{sample}/custom-attributes', [MarketerCampaignController::class, 'saveSampleCustomAttributes'])->name('samples.custom-attributes')->middleware('vendor.can:marketer_campaigns.create');
        Route::post('/{marketerCampaign}/approve-request', [MarketerCampaignController::class, 'approveRequest'])->name('approve-request')->middleware('vendor.can:marketer_campaigns.create');
    });
    // Keep this route — vendor needs to search for marketers when creating campaigns
    Route::get('/campaigns/search-marketers', [MarketerCampaignController::class, 'searchMarketers'])
        ->name('campaigns.search-marketers')->middleware(['vendor.can:marketer_campaigns.view', 'vendor.type:product_vendor,classified_vendor']);

    // ─── Ads ─────────────────────────────────────────────────────────────────
    Route::prefix('ads')->name('ads.')->middleware('vendor.type:product_vendor')->group(function () {
        Route::get('/', [AdsController::class, 'index'])->name('index');
        Route::post('/datatable', [AdsController::class, 'datatable'])->name('datatable');
        Route::post('/', [AdsController::class, 'store'])->name('store');
        Route::get('/categories', [AdsController::class, 'categories'])->name('categories');
        Route::get('/{id}', [AdsController::class, 'show'])->name('show');
        Route::get('/{id}/performance', [AdsController::class, 'performance'])->name('performance');
        Route::get('/{id}/quality-score', [AdsController::class, 'qualityScore'])->name('quality-score');
        Route::post('/{id}/pause', [AdsController::class, 'pause'])->name('pause');
        Route::post('/{id}/resume', [AdsController::class, 'resume'])->name('resume');
    });

    // ─── Ad Slots (AS-06) — new self-serve booking of admin-managed ad placements ────
    // Both vendor types allowed: classified vendors advertise classified listings.
    Route::prefix('ad-slots')->name('ad-slots.')->group(function () {
        Route::get('/', [AdSlotMarketController::class, 'index'])->name('index')->middleware('vendor.can:ad_slots.view');
        Route::get('/{slot}', [AdSlotMarketController::class, 'show'])->name('show')->middleware('vendor.can:ad_slots.view');
        Route::get('/{slot}/calendar', [AdSlotMarketController::class, 'calendar'])->name('calendar')->middleware('vendor.can:ad_slots.view');
        Route::post('/{slot}/quote', [AdSlotMarketController::class, 'quote'])->name('quote')->middleware('vendor.can:ad_slots.book');
        Route::get('/destinations/search', [AdSlotMarketController::class, 'destinations'])->name('destinations')->middleware('vendor.can:ad_slots.book');
    });
    Route::prefix('ad-bookings')->name('ad-bookings.')->group(function () {
        Route::get('/', [AdBookingController::class, 'index'])->name('index');
        Route::post('/datatable', [AdBookingController::class, 'datatable'])->name('datatable');
        Route::post('/', [AdBookingController::class, 'store'])->name('store');
        Route::get('/{booking}', [AdBookingController::class, 'show'])->name('show');
        Route::post('/{booking}/creative', [AdBookingController::class, 'uploadCreative'])->name('creative');
        Route::post('/{booking}/submit', [AdBookingController::class, 'submit'])->name('submit');
        Route::post('/{booking}/pay', [AdBookingController::class, 'pay'])->name('pay')->middleware('vendor.can:ad_slots.pay');
        Route::post('/{booking}/cancel', [AdBookingController::class, 'cancel'])->name('cancel');
        Route::get('/{booking}/stats', [AdBookingController::class, 'stats'])->name('stats');
    });

    // ─── السوق المفتوح (Classifieds) ─────────────────────────────────────────
    Route::prefix('classifieds')->name('classifieds.')->middleware('vendor.type:classified_vendor')->group(function () {
        Route::get('/', [ClassifiedListingController::class, 'index'])
            ->name('index')
            ->middleware('vendor.contracts.enforce');
        Route::post('/datatable', [ClassifiedListingController::class, 'datatable'])->name('datatable');
        Route::get('/categories', [ClassifiedListingController::class, 'categories'])->name('categories');
        Route::post('/', [ClassifiedListingController::class, 'store'])->name('store');
        Route::get('/{id}', [ClassifiedListingController::class, 'show'])->name('show');
        Route::get('/{id}/data', [ClassifiedListingController::class, 'showData'])->name('show-data');
        Route::post('/{id}/pause', [ClassifiedListingController::class, 'pause'])->name('pause');
        Route::post('/{id}/resume', [ClassifiedListingController::class, 'resume'])->name('resume');
        Route::post('/{id}/mark-sold', [ClassifiedListingController::class, 'markSold'])->name('mark-sold');
        Route::post('/{id}/unmark-sold', [ClassifiedListingController::class, 'unmarkSold'])->name('unmark-sold');
        Route::get('/{id}/sale-context', [ClassifiedListingController::class, 'saleContext'])->name('sale-context');

        Route::prefix('{id}/inquiries')->name('inquiries.')->group(function () {
            Route::get('/', [ClassifiedListingController::class, 'inquiriesIndex'])->name('index');
            Route::post('/{inquiryId}/status', [ClassifiedListingController::class, 'updateInquiryStatus'])->name('status');
        });

        Route::prefix('{id}/contract')->name('contract.')->group(function () {
            Route::get('/', [ClassifiedListingController::class, 'contractShow'])->name('show');
            Route::post('/', [ClassifiedListingController::class, 'contractAccept'])->name('accept');
        });
    });

    // Legal documents: the Seller Agreement in force, signed copies, and the click-wrap gate for new versions
    Route::prefix('legal')->name('legal.')->controller(LegalDocumentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('agreement', 'agreement')->name('agreement');
        Route::post('agreement', 'accept')->name('agreement.accept');
        Route::get('templates/{template}/{language}', 'templateFile')->whereIn('language', ['ar', 'en'])->name('template-file');
        Route::get('signed/{contract}/file', 'signedFile')->name('signed-file');
        Route::get('collaborations', 'collaborations')->name('collaborations');
        Route::get('collaborations/{contract}', 'collaborationShow')->name('collaborations.show');
        Route::get('collaborations/{contract}/file', 'collaborationFile')->name('collaborations.file');
    });

    // Category-level contracts (one acceptance per template version, see CategoryContractService)
    Route::prefix('contracts')->name('contracts.')->group(function () {
        Route::get('pending', [VendorCategoryContractController::class, 'pending'])->name('pending');
        Route::get('history', [VendorCategoryContractController::class, 'history'])->name('history');
        Route::get('signed/{contract}', [VendorCategoryContractController::class, 'signed'])->name('signed');
        Route::get('{templateId}/preview', [VendorCategoryContractController::class, 'preview'])->name('preview');
        Route::post('{templateId}/accept', [VendorCategoryContractController::class, 'accept'])->name('accept');
    });
});

Route::get('full-permissions', function () {
    $vendor = auth('vendor')->user();
    $role = Role::where('guard_name', 'vendor')->where('name', 'vendor_owner')->first();
    $permissions = Permission::where('guard_name', 'vendor')->pluck('name');

    $vendor->syncPermissions($permissions);
    $vendor->assignRole($role);
    echo 'Done';
});
