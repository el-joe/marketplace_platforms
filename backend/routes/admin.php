<?php

use App\Enums\MediaContext;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdCampaignController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminGiftCardController;
use App\Http\Controllers\Admin\AdminHubController;
use App\Http\Controllers\Admin\AdminListingController;
use App\Http\Controllers\Admin\AdminListingInventoryController;
use App\Http\Controllers\Admin\AdminListingReviewController;
use App\Http\Controllers\Admin\AdminVoucherController;
use App\Http\Controllers\Admin\AdSlotController;
use App\Http\Controllers\Admin\AdSupportArticleController;
use App\Http\Controllers\Admin\AdSupportCollectionController;
use App\Http\Controllers\Admin\AiDashboardController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AppContextController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\PasswordSetupController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BestsellerController;
use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\BookableUnitController as AdminBookableUnitController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\BrandRequestController;
use App\Http\Controllers\Admin\CampaignEngineController;
use App\Http\Controllers\Admin\CampaignProposalController;
use App\Http\Controllers\Admin\CarrierClaimController;
use App\Http\Controllers\Admin\CarrierScorecardController;
use App\Http\Controllers\Admin\CartCardOfferController;
use App\Http\Controllers\Admin\CartUpsellController;
use App\Http\Controllers\Admin\CategoryCommissionTierController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CategoryCountryCommissionController;
use App\Http\Controllers\Admin\CategoryShippingMethodController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\ClassifiedCategoryCommissionController;
use App\Http\Controllers\Admin\ClassifiedCategoryController;
use App\Http\Controllers\Admin\ClassifiedListingController;
use App\Http\Controllers\Admin\CodSettlementController;
use App\Http\Controllers\Admin\ContractSignatureController;
use App\Http\Controllers\Admin\ContractTemplateController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CouponParticipationInvitationController;
use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\CurrencyExchangeRateController;
use App\Http\Controllers\Admin\CustomerContractController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerLoyaltyController;
use App\Http\Controllers\Admin\CustomPageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryAgentController;
use App\Http\Controllers\Admin\DeliveryAssignmentController;
use App\Http\Controllers\Admin\DeliveryPayoutController;
use App\Http\Controllers\Admin\DeliveryZoneController;
use App\Http\Controllers\Admin\DisputeController;
use App\Http\Controllers\Admin\DocsController;
use App\Http\Controllers\Admin\ExclusiveContractController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\FbnController;
use App\Http\Controllers\Admin\FbnInboundFeeController;
use App\Http\Controllers\Admin\FbnMinimumPriceController;
use App\Http\Controllers\Admin\FbnRemovalController;
use App\Http\Controllers\Admin\FbtController;
use App\Http\Controllers\Admin\FinancialReportController;
use App\Http\Controllers\Admin\FlashSaleController;
use App\Http\Controllers\Admin\FooterSettingsController;
use App\Http\Controllers\Admin\HelpCenterArticleController;
use App\Http\Controllers\Admin\HelpCenterCategoryController;
use App\Http\Controllers\Admin\InternationalShippingEligibilityController;
use App\Http\Controllers\Admin\InternationalShippingRateController;
use App\Http\Controllers\Admin\LedgerController;
use App\Http\Controllers\Admin\LiveStreamController;
use App\Http\Controllers\Admin\LoyaltyProgramController;
use App\Http\Controllers\Admin\MailTestController;
use App\Http\Controllers\Admin\MarketerAdPackageController;
use App\Http\Controllers\Admin\MarketerCampaignController;
use App\Http\Controllers\Admin\MarketerChallengeController;
use App\Http\Controllers\Admin\MarketerCollaborationContractController;
use App\Http\Controllers\Admin\MarketerContractController;
use App\Http\Controllers\Admin\MarketerController;
use App\Http\Controllers\Admin\MarketerJobController;
use App\Http\Controllers\Admin\MarketerListingController;
use App\Http\Controllers\Admin\MarketerSettingsController;
use App\Http\Controllers\Admin\MarketingFeeController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PackagingSupplyController;
use App\Http\Controllers\Admin\PackagingSupplyTypeController;
use App\Http\Controllers\Admin\PageBuilderController;
use App\Http\Controllers\Admin\PageBuilderV2Controller;
use App\Http\Controllers\Admin\PaidAdBookingController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\PaymentGatewayRuleController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\PlatformPromoLinkController;
use App\Http\Controllers\Admin\PortalAnalyticsController;
use App\Http\Controllers\Admin\PortalContentController;
use App\Http\Controllers\Admin\PosReportController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductCostController;
use App\Http\Controllers\Admin\ProductHighlightController;
use App\Http\Controllers\Admin\ProductLinkCommissionRuleController;
use App\Http\Controllers\Admin\ProductPlacementController;
use App\Http\Controllers\Admin\ProductRequestController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShippingCompanyController;
use App\Http\Controllers\Admin\ShippingDistancePricingController;
use App\Http\Controllers\Admin\ShippingMethodController;
use App\Http\Controllers\Admin\ShippingSettingController;
use App\Http\Controllers\Admin\ShippingSubsidyController;
use App\Http\Controllers\Admin\ShippingWeightSlabController;
use App\Http\Controllers\Admin\ShippingZoneController;
use App\Http\Controllers\Admin\StaticPageController;
use App\Http\Controllers\Admin\StoreController;
use App\Http\Controllers\Admin\StoreStaffController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\SupportTicketController;
use App\Http\Controllers\Admin\SystemToolsController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\TrashController;
use App\Http\Controllers\Admin\TravelAgencyChangeRequestController;
use App\Http\Controllers\Admin\TravelAgencyController;
use App\Http\Controllers\Admin\TravelBookingController;
use App\Http\Controllers\Admin\TravelCategoryController;
use App\Http\Controllers\Admin\TravelCityController;
use App\Http\Controllers\Admin\TravelCountryController;
use App\Http\Controllers\Admin\TravelInclusionController;
use App\Http\Controllers\Admin\TravelPackageController;
use App\Http\Controllers\Admin\TravelPackageInquiryController;
use App\Http\Controllers\Admin\VendorAcquisitionController;
use App\Http\Controllers\Admin\VendorApplicationController;
use App\Http\Controllers\Admin\VendorChangeRequestController;
use App\Http\Controllers\Admin\VendorContractAcceptanceController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\VendorDocumentTypeController;
use App\Http\Controllers\Admin\VendorListingController;
use App\Http\Controllers\Admin\VendorLoyaltyInstoreController;
use App\Http\Controllers\Admin\VendorProductCertificationController;
use App\Http\Controllers\Admin\VendorSectionLockController;
use App\Http\Controllers\Admin\WalletController;
use App\Http\Controllers\Admin\WarehouseController;
use App\Http\Controllers\Admin\WarehouseShippingSurchargeController;
use App\Http\Controllers\Admin\WarrantyClaimController;
use App\Http\Controllers\Admin\WarrantyPlanController;
use App\Http\Controllers\Admin\WarrantyPurchaseController;
use App\Http\Controllers\Admin\WishlistOverviewController;
use App\Http\Controllers\Ai\AiAssistController;
use App\Http\Controllers\Api\QrCodeController;
use App\Http\Controllers\NotificationController;
use App\Services\NavigationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes
| Loaded inside: Route::domain('admin.*')->name('admin.')->group(...)
|--------------------------------------------------------------------------
*/

// ─── Auth: Guest routes (login) ─────────────────────────────────────────────────────
Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

    // Self-service "forgot password" (generic answer, rate-limited per IP)
    Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'send'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    // Set-password / reset page opened from the emailed single-use link (broker: admins)
    Route::get('/reset-password/{token}', [PasswordSetupController::class, 'show'])->name('password.reset');
    Route::post('/reset-password', [PasswordSetupController::class, 'update'])->name('password.update');
});

// ─── Locale switcher (public) ───────────────────────────────────────────────────
Route::post('/set-locale', function (Request $request) {
    $locale = $request->input('locale', 'en');
    if (in_array($locale, config('app.supported_locales', ['en', 'ar']), true)) {
        session(['locale' => $locale]);
    }

    return response()->json(['success' => true]);
})->name('set-locale');

// ─── Broadcasting auth (Reverb channel authorization for admin guard) ────────────
Broadcast::routes(['middleware' => ['web', 'auth.admin'], 'guard' => 'admin']);

// ─── All protected admin routes ───────────────────────────────────────────────────
// admin.timezone: admins enter date-times in Oman time; they are converted to UTC for storage.
Route::middleware(['auth.admin', 'admin.vendor.scope', 'admin.timezone'])->group(function () {

    // Redirect legacy/incorrect URL to correct admin travel bookable-units path
    Route::redirect('travel-agencies/bookable-units', 'travel/bookable-units');
    Route::get('travel-agencies/bookable-units/{any}', fn ($any) => redirect('travel/bookable-units/'.$any))->where('any', '.*');

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // ─── Profile ──────────────────────────────────────────────────────────────────
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ─── Dashboard ────────────────────────────────────────────────────────────────
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('admin.permission:dashboard.view');
    Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->middleware('admin.permission:dashboard.view')->name('dashboard.stats');
    Route::get('/dashboard/revenue-chart', [DashboardController::class, 'revenueChart'])->middleware('admin.permission:dashboard.view')->name('dashboard.revenue-chart');
    Route::get('/dashboard/orders-by-status', [DashboardController::class, 'ordersByStatus'])->middleware('admin.permission:dashboard.view')->name('dashboard.orders-by-status');
    Route::get('/dashboard/recent-orders', [DashboardController::class, 'recentOrders'])->middleware('admin.permission:dashboard.view')->name('dashboard.recent-orders');
    Route::get('/dashboard/top-sellers', [DashboardController::class, 'topSellers'])->middleware('admin.permission:dashboard.view')->name('dashboard.top-sellers');
    Route::get('/dashboard/pending-items', [DashboardController::class, 'pendingItems'])->middleware('admin.permission:dashboard.view')->name('dashboard.pending-items');
    Route::get('/dashboard/low-stock', [DashboardController::class, 'lowStock'])->middleware('admin.permission:dashboard.view')->name('dashboard.low-stock');

    // ─── Hubs (redesign Phase 2, owner-approved): read-only landing pages linking existing screens.
    // Permission = any-of the linked screens' own route permissions (NavigationService::ADMIN_HUB_PERMISSIONS).
    Route::prefix('hubs')->name('hubs.')->group(function () {
        Route::get('/finance', [AdminHubController::class, 'finance'])->name('finance')
            ->middleware('admin.permission:'.NavigationService::ADMIN_HUB_PERMISSIONS['finance']);
        Route::get('/people', [AdminHubController::class, 'people'])->name('people')
            ->middleware('admin.permission:'.NavigationService::ADMIN_HUB_PERMISSIONS['people']);
        Route::get('/reports', [AdminHubController::class, 'reports'])->name('reports')
            ->middleware('admin.permission:'.NavigationService::ADMIN_HUB_PERMISSIONS['reports']);
    });

    // ─── Products ─────────────────────────────────────────────────────────────────
    Route::prefix('products')->name('products.')->middleware('admin.permission:products.view')->group(function () {
        // Specific paths BEFORE the {product} wildcard
        Route::get('/create', [ProductController::class, 'create'])->name('create')->middleware('admin.permission:products.create');
        Route::post('/datatable', [ProductController::class, 'datatable'])->name('datatable');
        Route::post('/bulk', [ProductController::class, 'bulkAction'])->name('bulk')->middleware('admin.permission:products.edit|products.delete|products.publish');
        Route::post('/generate-variants', [ProductController::class, 'generateVariants'])->name('generate-variants')->middleware('admin.permission:products.create|products.edit');
        Route::post('/upload-image', [ProductController::class, 'uploadImage'])->name('upload-image')->middleware('admin.permission:products.create|products.edit');
        Route::get('/check-duplicate', [ProductController::class, 'checkDuplicate'])->name('check-duplicate');
        Route::get('/check-gtin', [ProductController::class, 'checkGtin'])->name('check-gtin');
        Route::post('/validate', [ProductController::class, 'validateStore'])->name('validate')->middleware('admin.permission:products.create');
        Route::delete('/delete-image/{mediaId}', [ProductController::class, 'deleteImage'])->name('delete-image')->middleware('admin.permission:products.edit');
        Route::post('/country-settings/{setting}', [ProductController::class, 'updateCountrySetting'])->name('update-country-setting')->middleware('admin.permission:products.edit');

        // CRUD
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::post('/', [ProductController::class, 'store'])->name('store')->middleware('admin.permission:products.create');
        Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');
        Route::post('/{product}/reorder-images', [ProductController::class, 'reorderImages'])->name('reorder-images')->middleware('admin.permission:products.edit');
        Route::get('/{product}/country-settings', [ProductController::class, 'countrySettings'])->name('country-settings');
        Route::post('/{product}/validate', [ProductController::class, 'validateUpdate'])->name('validate-update')->middleware('admin.permission:products.edit');
        Route::put('/{product}', [ProductController::class, 'update'])->name('update')->middleware('admin.permission:products.edit');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy')->middleware('admin.permission:products.delete');
        Route::patch('/{product}/hide', [ProductController::class, 'hide'])->name('hide')->middleware('admin.permission:products.edit');
        Route::get('/{product}/placements', [ProductPlacementController::class, 'show'])->name('placements.show');
        Route::put('/{product}/placements', [ProductPlacementController::class, 'update'])->name('placements.update')->middleware('admin.permission:products.edit');
        Route::patch('/{product}/restore', [ProductController::class, 'restore'])->name('restore')->middleware('admin.permission:products.edit');
        Route::delete('/{product}/variants/{variant}', [ProductController::class, 'destroyVariant'])->name('variants.destroy')->middleware('admin.permission:products.delete');
        Route::patch('/{product}/variants/{variant}/hide', [ProductController::class, 'hideVariant'])->name('variants.hide')->middleware('admin.permission:products.edit');

        // ── Variant slug management ────────────────────────────────────────────
        Route::get('/{product}/variants/{variant}', [ProductController::class, 'variantDetail'])
            ->name('variants.show');
        Route::get('/{product}/variants/{variant}/slug-preview', [ProductController::class, 'slugPreview'])
            ->name('variants.slug-preview');
        Route::get('/variants/{variant}/url-info', [ProductController::class, 'variantUrlInfo'])
            ->name('variants.url-info');
        Route::patch('/{product}/variants/{variant}/regenerate-slug', [ProductController::class, 'regenerateVariantSlug'])
            ->name('variants.regenerate-slug')
            ->middleware('admin.permission:products.edit');
        Route::get('/{product}/variants/{variant}/images', [ProductController::class, 'variantImages'])
            ->name('variants.images');
        Route::post('/{product}/variants/{variant}/reorder-images', [ProductController::class, 'reorderVariantImages'])
            ->name('variants.reorder-images')
            ->middleware('admin.permission:products.edit');

        // ── Frequently bought together ─────────────────────────────────────────
        Route::prefix('/{product}/frequently-bought-together')->name('frequently-bought-together.')->group(function () {
            Route::get('/', [ProductController::class, 'frequentlyBoughtTogetherIndex'])->name('index');
            Route::get('/search', [ProductController::class, 'frequentlyBoughtTogetherSearch'])->name('search');
            Route::post('/', [ProductController::class, 'frequentlyBoughtTogetherAdd'])->name('add')->middleware('admin.permission:products.edit');
            Route::delete('/{relatedProduct}', [ProductController::class, 'frequentlyBoughtTogetherRemove'])->name('remove')->middleware('admin.permission:products.edit');
            Route::post('/reorder', [ProductController::class, 'frequentlyBoughtTogetherReorder'])->name('reorder')->middleware('admin.permission:products.edit');
        });

        // ── Cost Reference (requires elevated permission) ─────────────────────
        Route::prefix('/{product}/cost')->name('cost.')->group(function () {
            Route::get('/', [ProductCostController::class, 'show'])->name('show')->middleware('admin.permission:products.cost_data.view');
            Route::post('/', [ProductCostController::class, 'save'])->name('save')->middleware('admin.permission:products.cost_data.edit');
            Route::post('/calculate', [ProductCostController::class, 'calculateMargin'])->name('calculate')->middleware('admin.permission:products.cost_data.view');
            Route::post('/check-competitors', [ProductCostController::class, 'checkCompetitorPrices'])->name('check-competitors')->middleware('admin.permission:products.cost_data.edit');
        });
    });

    // ─── Product Requests (vendor/marketer requests for new catalog products) ─────
    // Approval = completing the product form: approve redirects to products.create?product_request={id}.
    Route::prefix('product-requests')->name('product-requests.')->group(function () {
        Route::get('/', [ProductRequestController::class, 'index'])->name('index')->middleware('admin.permission:product_requests.view');
        Route::get('/{productRequest}', [ProductRequestController::class, 'show'])->name('show')->middleware('admin.permission:product_requests.view');
        Route::get('/{productRequest}/approve', [ProductRequestController::class, 'approve'])->name('approve')->middleware('admin.permission:product_requests.review');
        // Client item 14: requests carrying the full product form create the product directly
        Route::post('/{productRequest}/create-product', [ProductRequestController::class, 'createProduct'])->name('create-product')->middleware('admin.permission:product_requests.review');
        Route::post('/{productRequest}/reject', [ProductRequestController::class, 'reject'])->name('reject')->middleware('admin.permission:product_requests.review');
    });

    // ─── Branded QR Code Downloads (Admin) ───────────────────────────────────────
    Route::prefix('qr')->name('qr.')->middleware('admin.permission:products.view')->group(function () {
        Route::get('/product/{slug}', [QrCodeController::class, 'product'])->name('product');
        Route::get('/vendor/{slug}', [QrCodeController::class, 'vendor'])->name('vendor');
        Route::get('/marketer/{slug}', [QrCodeController::class, 'marketer'])->name('marketer');
    });

    // ─── Product Highlights ──────────────────────────────────────────────────────
    Route::prefix('product-highlights')->name('product-highlights.')->middleware('admin.permission:products.view')->group(function () {
        Route::get('/create', [ProductHighlightController::class, 'create'])->name('create');
        Route::post('/datatable', [ProductHighlightController::class, 'datatable'])->name('datatable');
        Route::get('/search/products', [ProductHighlightController::class, 'searchProducts'])->name('search.products');
        Route::get('/', [ProductHighlightController::class, 'index'])->name('index');
        Route::post('/', [ProductHighlightController::class, 'store'])->name('store')->middleware('admin.permission:products.edit');
        Route::get('/{productHighlight}/edit', [ProductHighlightController::class, 'edit'])->name('edit');
        Route::patch('/{productHighlight}', [ProductHighlightController::class, 'update'])->name('update')->middleware('admin.permission:products.edit');
        Route::delete('/{productHighlight}', [ProductHighlightController::class, 'destroy'])->name('destroy')->middleware('admin.permission:products.edit');
    });

    // ─── Product Relations / Frequently Bought Together (overview) ─────────────
    Route::prefix('fbt')->name('fbt.')->middleware('admin.permission:products.view')->group(function () {
        Route::post('/datatable', [FbtController::class, 'datatable'])->name('datatable');
        Route::get('/', [FbtController::class, 'index'])->name('index');
    });

    // ─── Bestseller Rankings (read-only) ────────────────────────────────────────
    Route::prefix('bestsellers')->name('bestsellers.')->middleware('admin.permission:products.view')->group(function () {
        Route::post('/datatable', [BestsellerController::class, 'datatable'])->name('datatable');
        Route::get('/', [BestsellerController::class, 'index'])->name('index');
    });

    // ─── Brands ──────────────────────────────────────────────────────────────────
    Route::prefix('brands')->name('brands.')->middleware('admin.permission:brands.view')->group(function () {
        Route::get('/create', [BrandController::class, 'create'])->name('create');
        Route::post('/datatable', [BrandController::class, 'datatable'])->name('datatable');
        Route::get('/search', [BrandController::class, 'search'])->name('search');
        Route::get('/', [BrandController::class, 'index'])->name('index');
        Route::post('/', [BrandController::class, 'store'])->name('store')->middleware('admin.permission:brands.create');
        Route::get('/{brand}/edit', [BrandController::class, 'edit'])->name('edit');
        Route::put('/{brand}', [BrandController::class, 'update'])->name('update')->middleware('admin.permission:brands.edit');
        Route::delete('/{brand}', [BrandController::class, 'destroy'])->name('destroy')->middleware('admin.permission:brands.delete');
        Route::post('/{brand}/upload-logo', [BrandController::class, 'uploadLogo'])
            ->name('upload-logo')->middleware('admin.permission:brands.edit');
        Route::delete('/{brand}/delete-logo', [BrandController::class, 'deleteLogo'])
            ->name('delete-logo')->middleware('admin.permission:brands.edit');
    });

    // ─── Brand Requests (vendor requests to add a brand) ─────────────────────────
    Route::prefix('brand-requests')->name('brand-requests.')->group(function () {
        Route::get('/', [BrandRequestController::class, 'index'])->name('index')->middleware('admin.permission:brand_requests.view');
        Route::post('/{brandRequest}/approve', [BrandRequestController::class, 'approve'])->name('approve')->middleware('admin.permission:brand_requests.review');
        Route::post('/{brandRequest}/reject', [BrandRequestController::class, 'reject'])->name('reject')->middleware('admin.permission:brand_requests.review');
    });

    // ─── Warranty Plans ─────────────────────────────────────────────────────────────
    Route::prefix('warranty-plans')->name('warranty-plans.')->middleware('admin.permission:warranty_plans.view')->group(function () {
        Route::get('/create', [WarrantyPlanController::class, 'create'])->name('create');
        Route::post('/datatable', [WarrantyPlanController::class, 'datatableData'])->name('datatable');
        Route::get('/', [WarrantyPlanController::class, 'index'])->name('index');
        Route::post('/', [WarrantyPlanController::class, 'store'])->name('store')->middleware('admin.permission:warranty_plans.create');
        Route::get('/{warrantyPlan}/edit', [WarrantyPlanController::class, 'edit'])->name('edit');
        Route::patch('/{warrantyPlan}', [WarrantyPlanController::class, 'update'])->name('update')->middleware('admin.permission:warranty_plans.edit');
        Route::post('/{warrantyPlan}/toggle', [WarrantyPlanController::class, 'toggleActive'])->name('toggle')->middleware('admin.permission:warranty_plans.edit');
        Route::delete('/{warrantyPlan}', [WarrantyPlanController::class, 'destroy'])->name('destroy')->middleware('admin.permission:warranty_plans.delete');
    });

    // ─── Notifications ────────────────────────────────────────────────────────────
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

    // ─── Categories (CRUD) ────────────────────────────────────────────────────────
    Route::prefix('categories')->name('categories.')->middleware('admin.permission:categories.view')->group(function () {
        Route::get('/create', [CategoryController::class, 'create'])->name('create');
        Route::post('/reorder', [CategoryController::class, 'reorder'])->name('reorder')->middleware('admin.permission:categories.edit');
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::post('/', [CategoryController::class, 'store'])->name('store')->middleware('admin.permission:categories.create');
        Route::get('/{category}/edit', [CategoryController::class, 'edit'])->name('edit');
        Route::put('/{category}', [CategoryController::class, 'update'])->name('update')->middleware('admin.permission:categories.edit');
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy')->middleware('admin.permission:categories.delete');
        Route::post('/{category}/toggle-featured', [CategoryController::class, 'toggleFeatured'])->name('toggle-featured')->middleware('admin.permission:categories.edit');
        Route::post('/{category}/toggle-visible', [CategoryController::class, 'toggleVisible'])->name('toggle-visible')->middleware('admin.permission:categories.edit');
        Route::post('/{category}/toggle-footer-visible', [CategoryController::class, 'toggleFooterVisible'])->name('toggle-footer-visible')->middleware('admin.permission:categories.edit');
        Route::post('/{category}/sync-attributes', [CategoryController::class, 'syncAttributes'])->name('sync-attributes')->middleware('admin.permission:categories.edit');
        Route::get('/{category}/merge-preview', [CategoryController::class, 'mergePreview'])->name('merge-preview')->middleware('admin.permission:categories.merge');
        Route::post('/{category}/merge', [CategoryController::class, 'merge'])->name('merge')->middleware('admin.permission:categories.merge');
        Route::put('/{category}/country-commission', [CategoryCountryCommissionController::class, 'update'])->name('country-commission.update')->middleware('admin.permission:categories.edit');
        Route::post('/{category}/upload-image', [CategoryController::class, 'uploadImage'])->name('upload-image')->middleware('admin.permission:categories.edit');
        Route::delete('/{category}/delete-image', [CategoryController::class, 'deleteImage'])->name('delete-image')->middleware('admin.permission:categories.edit');

        Route::prefix('{category}/commission-tiers')->name('commission-tiers.')->group(function () {
            Route::get('/', [CategoryCommissionTierController::class, 'index'])->name('index');
            Route::middleware('admin.permission:categories.edit')->group(function () {
                Route::post('/', [CategoryCommissionTierController::class, 'store'])->name('store');
                Route::put('/{tier}', [CategoryCommissionTierController::class, 'update'])->name('update');
                Route::delete('/{tier}', [CategoryCommissionTierController::class, 'destroy'])->name('destroy');
            });
        });

        Route::prefix('{category}/shipping-methods')->name('shipping-methods.')->group(function () {
            Route::get('/', [CategoryShippingMethodController::class, 'index'])->name('index');
            Route::post('/', [CategoryShippingMethodController::class, 'store'])->name('store')->middleware('admin.permission:categories.edit');
            Route::put('/{csm}', [CategoryShippingMethodController::class, 'update'])->name('update')->middleware('admin.permission:categories.edit');
            Route::delete('/{csm}', [CategoryShippingMethodController::class, 'destroy'])->name('destroy')->middleware('admin.permission:categories.edit');
            Route::post('/reorder', [CategoryShippingMethodController::class, 'reorder'])->name('reorder')->middleware('admin.permission:categories.edit');
        });

        Route::get('/search', [CategoryController::class, 'search'])->name('search');

        Route::get('/{id}/attributes', [CategoryController::class, 'variantAttributes'])->name('attributes');

    });

    // ─── Custom Pages (CRUD) ──────────────────────────────────────────────────────
    Route::prefix('custom-pages')->name('custom-pages.')->middleware('admin.permission:categories.view')->group(function () {
        Route::get('/create', [CustomPageController::class, 'create'])->name('create');
        Route::post('/reorder', [CustomPageController::class, 'reorder'])->name('reorder')->middleware('admin.permission:categories.edit');
        Route::get('/', [CustomPageController::class, 'index'])->name('index');
        Route::post('/', [CustomPageController::class, 'store'])->name('store')->middleware('admin.permission:categories.create');
        Route::get('/{customPage}/edit', [CustomPageController::class, 'edit'])->name('edit');
        Route::put('/{customPage}', [CustomPageController::class, 'update'])->name('update')->middleware('admin.permission:categories.edit');
        Route::delete('/{customPage}', [CustomPageController::class, 'destroy'])->name('destroy')->middleware('admin.permission:categories.delete');
        Route::post('/{customPage}/toggle-active', [CustomPageController::class, 'toggleActive'])->name('toggle-active')->middleware('admin.permission:categories.edit');
        Route::post('/{customPage}/categories', [CustomPageController::class, 'syncCategories'])->name('categories.sync')->middleware('admin.permission:categories.edit');
        Route::post('/{customPage}/upload-image', [CustomPageController::class, 'uploadImage'])->name('upload-image')->middleware('admin.permission:categories.edit');
    });

    // ─── Attributes (CRUD) ────────────────────────────────────────────────────────
    Route::prefix('attributes')->name('attributes.')->middleware('admin.permission:attributes.view')->group(function () {
        Route::get('/create', [AttributeController::class, 'create'])->name('create');
        Route::post('/datatable', [AttributeController::class, 'datatable'])->name('datatable');
        Route::get('/', [AttributeController::class, 'index'])->name('index');
        Route::post('/', [AttributeController::class, 'store'])->name('store')->middleware('admin.permission:attributes.create');
        Route::get('/{attribute}/edit', [AttributeController::class, 'edit'])->name('edit');
        Route::put('/{attribute}', [AttributeController::class, 'update'])->name('update')->middleware('admin.permission:attributes.edit');
        Route::delete('/{attribute}', [AttributeController::class, 'destroy'])->name('destroy')->middleware('admin.permission:attributes.edit');
        Route::post('/{attribute}/values', [AttributeController::class, 'storeValue'])->name('values.store')->middleware('admin.permission:attributes.edit');
        Route::put('/{attribute}/values/{value}', [AttributeController::class, 'updateValue'])->name('values.update')->middleware('admin.permission:attributes.edit');
        Route::delete('/{attribute}/values/{value}', [AttributeController::class, 'destroyValue'])->name('values.destroy')->middleware('admin.permission:attributes.edit');
        Route::post('/{attribute}/values/reorder', [AttributeController::class, 'reorderValues'])->name('values.reorder')->middleware('admin.permission:attributes.edit');
        Route::post('/{attribute}/values/{value}/upload-swatch', [AttributeController::class, 'uploadValueSwatch'])
            ->name('values.upload-swatch')
            ->middleware('admin.permission:attributes.edit');
        Route::delete('/{attribute}/values/{value}/delete-swatch', [AttributeController::class, 'deleteValueSwatch'])
            ->name('values.delete-swatch')
            ->middleware('admin.permission:attributes.edit');
        Route::post('/{attribute}/values/{value}/regenerate-variant-slugs', [AttributeController::class, 'regenerateVariantSlugs'])
            ->name('values.regenerate-variant-slugs')
            ->middleware('admin.permission:attributes.edit');
    });

    Route::post('/country', function (Request $request) {
        $code = strtoupper(trim($request->input('country', '')));
        if ($code && preg_match('/^[A-Z]{2,3}$/', $code)) {
            session(['admin_country' => $code]);
        }

        return response()->json(['success' => true]);
    })->name('country');

    // ─── Placeholders ─────────────────────────────────────────────────────────────
    // ─── Orders ───────────────────────────────────────────────────────────────────

    Route::prefix('orders')->name('orders.')->middleware('admin.permission:orders.view')->group(function () {
        Route::post('/datatable', [OrderController::class, 'datatable'])->name('datatable');
        Route::post('/update-sub-order-status', [OrderController::class, 'updateSubOrderStatus'])->name('update-sub-order-status')->middleware('admin.permission:orders.edit');
        Route::post('/{id}/update-status', [OrderController::class, 'updateOrderStatus'])->name('update-status')->middleware('admin.permission:orders.edit');
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/{id}', [OrderController::class, 'show'])->name('show');
        Route::post('/{id}/force-cancel', [OrderController::class, 'forceCancel'])->name('force-cancel')->middleware('admin.permission:orders.cancel');
        Route::post('/{id}/cancel-items', [OrderController::class, 'cancelItems'])->name('cancel-items')->middleware('admin.permission:orders.cancel');
        Route::post('/{id}/refund', [OrderController::class, 'processRefund'])->name('refund')->middleware('admin.permission:orders.refund');
        Route::post('/{id}/dispute', [OrderController::class, 'escalateDispute'])->name('dispute')->middleware('admin.permission:orders.dispute');
        Route::post('/{id}/flag-fraud', [OrderController::class, 'flagFraud'])->name('flag-fraud')->middleware('admin.permission:orders.flag_fraud');
        Route::post('/{id}/cod-non-receipt-fee', [OrderController::class, 'chargeCodNonReceiptFee'])->name('cod-non-receipt-fee')->middleware('admin.permission:orders.edit');
    });
    Route::get('/sub-orders/{id}/next-statuses', [OrderController::class, 'nextStatuses'])->middleware('admin.permission:orders.view')->name('sub-orders.next-statuses');
    Route::get('/sub-orders/{subOrder}/shipping-methods', [OrderController::class, 'availableShippingMethods'])->middleware('admin.permission:orders.view')->name('orders.sub-orders.shipping-methods');
    Route::post('/sub-orders/{subOrder}/assign-shipping', [OrderController::class, 'assignShippingMethod'])->middleware('admin.permission:orders.view')->name('orders.sub-orders.assign-shipping')->middleware('admin.permission:orders.edit');
    Route::post('/sub-orders/{subOrder}/ship', [OrderController::class, 'ship'])->middleware('admin.permission:orders.edit')->name('orders.sub-orders.ship');
    // ─── Payouts ──────────────────────────────────────────────────────────────────

    Route::prefix('payouts')->name('payouts.')->middleware('admin.permission:payouts.view')->group(function () {
        Route::get('/', [PayoutController::class, 'index'])->name('index');
        Route::post('/datatable', [PayoutController::class, 'datatable'])->name('datatable');
        Route::get('/{payout}', [PayoutController::class, 'show'])->name('show');
        Route::post('/{payout}/approve', [PayoutController::class, 'approve'])->name('approve')->middleware('admin.permission:payouts.approve');
        Route::post('/{payout}/process', [PayoutController::class, 'process'])->name('process')->middleware('admin.permission:payouts.approve');
        Route::post('/{payout}/hold', [PayoutController::class, 'hold'])->name('hold')->middleware('admin.permission:payouts.approve');
        Route::post('/{payout}/recalculate', [PayoutController::class, 'recalculate'])->name('recalculate')->middleware('admin.permission:payouts.approve');
    });

    // ─── Vendor campaign proposals (M2-18) ───────────────────────────────────────
    Route::prefix('campaign-proposals')->name('campaign-proposals.')->middleware('admin.permission:campaign_proposals.view')->group(function () {
        Route::get('/', [CampaignProposalController::class, 'index'])->name('index');
        Route::get('/{proposal}', [CampaignProposalController::class, 'show'])->name('show')->whereUuid('proposal');
        Route::post('/{proposal}/review', [CampaignProposalController::class, 'review'])->name('review')->whereUuid('proposal')->middleware('admin.permission:campaign_proposals.review');
        Route::post('/{proposal}/messages', [CampaignProposalController::class, 'message'])->name('messages')->whereUuid('proposal')->middleware('admin.permission:campaign_proposals.review');
    });

    // ─── Flash Sales ──────────────────────────────────────────────────────────────

    Route::prefix('flash-sales')->name('flash-sales.')->middleware('admin.permission:flash_sales.view')->group(function () {

        // List + create
        Route::get('/', [FlashSaleController::class, 'index'])->name('index');
        Route::post('/datatable', [FlashSaleController::class, 'datatable'])->name('datatable');
        Route::get('/create', [FlashSaleController::class, 'create'])->name('create')
            ->middleware('admin.permission:flash_sales.create');
        Route::post('/', [FlashSaleController::class, 'store'])->name('store')
            ->middleware('admin.permission:flash_sales.create');

        // Misc (before /{flashSale} wildcard)
        Route::get('/price-history', [FlashSaleController::class, 'priceHistory'])->name('price-history');
        Route::get('/search/admin-listings', [FlashSaleController::class, 'searchAdminListings'])->name('search.admin-listings');
        Route::get('/search/vendor-listings', [FlashSaleController::class, 'searchVendorListings'])->name('search.vendor-listings');
        Route::get('/search/vendors', [FlashSaleController::class, 'searchVendors'])->name('search.vendors');
        Route::get('/search/marketers', [FlashSaleController::class, 'searchMarketers'])->name('search.marketers');

        // Submission review (before /{flashSale} wildcard)
        Route::post('/submissions/{submission}/review', [FlashSaleController::class, 'reviewSubmission'])
            ->name('submissions.review')
            ->middleware('admin.permission:flash_sales.review_submissions');

        Route::get('/submissions/{submission}/detail', [FlashSaleController::class, 'submissionDetail'])
            ->name('submissions.detail')
            ->middleware('admin.permission:flash_sales.review_submissions');

        // Per-sale routes
        Route::prefix('/{flashSale}')->group(function () {

            Route::get('/', [FlashSaleController::class, 'show'])->name('show');
            Route::get('/edit', [FlashSaleController::class, 'edit'])->name('edit')
                ->middleware('admin.permission:flash_sales.edit');
            Route::put('/', [FlashSaleController::class, 'update'])->name('update')
                ->middleware('admin.permission:flash_sales.edit');
            Route::delete('/', [FlashSaleController::class, 'destroy'])->name('destroy')
                ->middleware('admin.permission:flash_sales.edit');

            Route::post('/transition', [FlashSaleController::class, 'transition'])->name('transition')->middleware('admin.permission:flash_sales.edit');
            // Promotions engine tab (M2-03/12/13/15/16/17)
            Route::post('/campaign-engine', [CampaignEngineController::class, 'update'])->name('campaign-engine.update')->middleware('admin.permission:flash_sales.edit');
            Route::get('/campaign-engine/preview', [CampaignEngineController::class, 'preview'])->name('campaign-engine.preview');
            Route::post('/campaign-engine/enrol', [CampaignEngineController::class, 'enrol'])->name('campaign-engine.enrol')->middleware('admin.permission:flash_sales.edit');
            Route::get('/eligible-vendor-count', [FlashSaleController::class, 'eligibleVendorCount'])->name('eligible-vendor-count');
            Route::post('/invite-vendors', [FlashSaleController::class, 'inviteVendors'])->name('invite-vendors')->middleware('admin.permission:flash_sales.edit');
            Route::post('/invitations/datatable', [FlashSaleController::class, 'invitationsDatatable'])->name('invitations.datatable');
            Route::post('/invitations/{invitation}/resend', [FlashSaleController::class, 'resendInvitation'])->name('invitations.resend')
                ->middleware('admin.permission:flash_sales.edit');

            Route::post('/invite-marketers', [FlashSaleController::class, 'inviteMarketers'])->name('invite-marketers')
                ->middleware('admin.permission:flash_sales.edit');
            Route::get('/marketer-invitations', [FlashSaleController::class, 'marketerInvitations'])->name('marketer-invitations');

            Route::get('/submission-stats', [FlashSaleController::class, 'submissionStats'])->name('submission-stats');
            Route::post('/submissions/datatable', [FlashSaleController::class, 'submissionsDatatable'])->name('submissions.datatable');
            Route::post('/submissions', [FlashSaleController::class, 'storeSubmission'])->name('submissions.store')
                ->middleware('admin.permission:flash_sales.edit');
            Route::post('/bulk-review', [FlashSaleController::class, 'bulkReviewSubmissions'])->name('submissions.bulk-review')
                ->middleware('admin.permission:flash_sales.review_submissions');

            Route::get('/live-data', [FlashSaleController::class, 'liveMonitorData'])->name('live-data');
            Route::get('/analytics-data', [FlashSaleController::class, 'analyticsData'])->name('analytics-data');
        });
    });

    // ─── Shared media field (page builder / custom pages / static pages) ─────────
    // Gate = any context's permission; MediaLibraryController re-checks the requested context's own permission.

    Route::prefix('media')->name('media.')->middleware(MediaContext::routePermissionGate())->group(function () {
        Route::post('/upload', [MediaLibraryController::class, 'upload'])->name('upload');
        Route::get('/library', [MediaLibraryController::class, 'index'])->name('library');
    });

    // ─── Page Builder ──────────────────────────────────────────────────────────────

    Route::prefix('page-builder')->name('page-builder.')->middleware('admin.permission:pages.view')->group(function () {

        // Builder UI
        Route::get('/', [PageBuilderController::class, 'index'])->name('index');
        Route::get('/load', [PageBuilderController::class, 'loadPage'])->name('load');

        // Pages
        Route::post('/pages', [PageBuilderController::class, 'createPage'])->name('pages.create');
        Route::put('/pages/{page}', [PageBuilderController::class, 'updatePage'])->name('pages.update');
        Route::delete('/pages/{page}', [PageBuilderController::class, 'deletePage'])->name('pages.delete');
        Route::post('/pages/{page}/duplicate', [PageBuilderController::class, 'duplicatePage'])->name('pages.duplicate');
        Route::get('/pages/{page}/copy-check', [PageBuilderController::class, 'copyPageCheck'])->name('pages.copy-check');
        Route::post('/pages/{page}/copy-to-countries', [PageBuilderController::class, 'copyPageToCountries'])->name('pages.copy-to-countries');
        Route::post('/pages/{page}/publish', [PageBuilderController::class, 'publishPage'])->name('pages.publish');
        Route::post('/pages/{page}/clear-cache', [PageBuilderController::class, 'clearPageCache'])->name('pages.clear-cache');
        Route::get('/pages/{page}/revisions', [PageBuilderController::class, 'getPageRevisions'])->name('pages.revisions');
        Route::post('/page-revisions/{revision}/restore', [PageBuilderController::class, 'restorePageRevision'])->name('page-revisions.restore');

        // Sections
        Route::post('/sections', [PageBuilderController::class, 'addSection'])->name('sections.add');
        // (PUT / DELETE /sections/{section} are served by the v2 controller below; rows not converted to v2 fall through to the pre-v2 handlers.)
        Route::post('/sections/reorder', [PageBuilderController::class, 'reorderSections'])->name('sections.reorder');

        // ── Page Builder v2: template library, page structure, section instances, block content
        //    (docs/page-builder-v2/SPEC.md §8). Reads: pages.view (group). Writes: pages.manage. ──
        Route::get('/templates', [PageBuilderV2Controller::class, 'templates'])->name('templates');
        Route::get('/pages/{page}/structure', [PageBuilderV2Controller::class, 'structure'])->name('pages.structure');
        Route::get('/pages/{page}/preview-url', [PageBuilderV2Controller::class, 'previewUrl'])->name('pages.preview-url');
        Route::get('/sections/{section}', [PageBuilderV2Controller::class, 'showSection'])->name('sections.show');
        Route::get('/blocks/{block}/content', [PageBuilderV2Controller::class, 'showBlockContent'])->name('blocks.content.show');

        Route::middleware('admin.permission:pages.manage')->group(function () {
            Route::post('/pages/{page}/sections', [PageBuilderV2Controller::class, 'storeSection'])->name('pages.sections.store');
            Route::post('/pages/{page}/sections/reorder', [PageBuilderV2Controller::class, 'reorderSections'])->name('pages.sections.reorder');
            Route::post('/pages/{page}/reset-default', [PageBuilderV2Controller::class, 'resetDefault'])->name('pages.reset-default');
            Route::put('/sections/{section}', [PageBuilderV2Controller::class, 'updateSection'])->name('sections.update');
            Route::delete('/sections/{section}', [PageBuilderV2Controller::class, 'destroySection'])->name('sections.delete');
            Route::post('/sections/{section}/duplicate', [PageBuilderV2Controller::class, 'duplicateSection'])->name('sections.duplicate');
            Route::post('/sections/{section}/toggle', [PageBuilderV2Controller::class, 'toggleSection'])->name('sections.toggle');
            Route::post('/blocks/{block}/content', [PageBuilderV2Controller::class, 'saveBlockContent'])->name('blocks.content');
            Route::post('/blocks/{block}/remove-extra-items', [PageBuilderV2Controller::class, 'removeExtraItems'])->name('blocks.remove-extra-items');
        });

        // Blocks
        Route::post('/blocks', [PageBuilderController::class, 'addBlock'])->name('blocks.add');
        Route::get('/blocks/{block}/config', [PageBuilderController::class, 'getBlockConfig'])->name('blocks.get-config');
        Route::get('/blocks/{block}/analytics', [PageBuilderController::class, 'blockAnalytics'])->name('blocks.analytics');
        Route::post('/blocks/{block}/config', [PageBuilderController::class, 'updateBlockConfig'])->name('blocks.config');
        Route::post('/blocks/{block}/visibility', [PageBuilderController::class, 'updateBlockVisibility'])->name('blocks.visibility');
        Route::post('/blocks/{block}/assign-column', [PageBuilderController::class, 'assignBlockColumn'])->name('blocks.assign-column');
        Route::delete('/blocks/{block}', [PageBuilderController::class, 'removeBlock'])->name('blocks.remove');
        Route::post('/reorder', [PageBuilderController::class, 'reorderBlocks'])->name('reorder');

        // Block revisions
        Route::get('/blocks/{block}/revisions', [PageBuilderController::class, 'getRevisions'])->name('blocks.revisions');
        Route::post('/revisions/{revision}/restore', [PageBuilderController::class, 'restoreBlockRevision'])->name('revisions.restore');

        // Slides
        Route::get('/blocks/{block}/slides', [PageBuilderController::class, 'getSlides'])->name('slides.list');
        Route::post('/blocks/{block}/slides', [PageBuilderController::class, 'saveSlide'])->name('slides.save');
        Route::delete('/slides/{slide}', [PageBuilderController::class, 'deleteSlide'])->name('slides.delete');
        Route::post('/blocks/{block}/slides/reorder', [PageBuilderController::class, 'reorderSlides'])->name('slides.reorder');

        // Ad images
        Route::get('/blocks/{block}/ad-images', [PageBuilderController::class, 'getAdImages'])->name('ad-images.list');
        Route::post('/blocks/{block}/ad-images', [PageBuilderController::class, 'saveAdImage'])->name('ad-images.save');
        Route::delete('/ad-images/{adImage}', [PageBuilderController::class, 'deleteAdImage'])->name('ad-images.delete');
        Route::post('/blocks/{block}/ad-images/reorder', [PageBuilderController::class, 'reorderAdImages'])->name('ad-images.reorder');

        // Slide image upload
        Route::post('/slides/upload-image', [PageBuilderController::class, 'uploadSlideImage'])->name('slides.upload-image');

        // Ad image upload
        Route::post('/ad-images/upload-image', [PageBuilderController::class, 'uploadAdImage'])->name('ad-images.upload-image');
        Route::post('/promo-tiles/upload-image', [PageBuilderController::class, 'uploadPromoTileImage'])->name('promo-tiles.upload-image');

        // Section background image upload
        Route::post('/sections/upload-background-image', [PageBuilderController::class, 'uploadSectionBackgroundImage'])->name('sections.upload-background-image');

        // Search (for manual selectors)
        Route::get('/search/products', [PageBuilderController::class, 'searchProducts'])->name('search.products');
        Route::get('/search/categories', [PageBuilderController::class, 'searchCategories'])->name('search.categories');
        Route::get('/search/brands', [PageBuilderController::class, 'searchBrands'])->name('search.brands');
        Route::get('/search/vendors', [PageBuilderController::class, 'searchVendors'])->name('search.vendors');
        Route::get('/search/custom-pages', [PageBuilderController::class, 'searchCustomPages'])->name('search.custom-pages');
        Route::get('/search/flash-sales', [PageBuilderController::class, 'searchFlashSales'])->name('search.flash-sales');
        Route::get('/search/banners', [PageBuilderV2Controller::class, 'searchBanners'])->name('search.banners');
        Route::get('/search/vendor-listings', [PageBuilderController::class, 'searchVendorListings'])->name('search.vendor-listings');
        Route::get('/search/admin-listings', [PageBuilderController::class, 'searchAdminListings'])->name('search.admin-listings');

        // Block product pickers
        Route::get('/blocks/{block}/products', [PageBuilderController::class, 'getBlockProducts'])->name('products.list');
        Route::post('/blocks/{block}/products', [PageBuilderController::class, 'addBlockProduct'])->name('products.add');
        Route::delete('/block-products/{blockProduct}', [PageBuilderController::class, 'removeBlockProduct'])->name('products.remove');
        Route::post('/blocks/{block}/products/reorder', [PageBuilderController::class, 'reorderBlockProducts'])->name('products.reorder');

        // Block category pickers (category_pills)
        Route::get('/blocks/{block}/categories', [PageBuilderController::class, 'getBlockCategories'])->name('categories.list');
        Route::post('/blocks/{block}/categories', [PageBuilderController::class, 'addBlockCategory'])->name('categories.add');
        Route::delete('/block-categories/{blockCategory}', [PageBuilderController::class, 'removeBlockCategory'])->name('categories.remove');
        Route::post('/blocks/{block}/categories/reorder', [PageBuilderController::class, 'reorderBlockCategories'])->name('categories.reorder');

        // Block seller pickers (brand_strip)
        Route::get('/blocks/{block}/sellers', [PageBuilderController::class, 'getBlockSellers'])->name('sellers.list');
        Route::post('/blocks/{block}/sellers', [PageBuilderController::class, 'addBlockSeller'])->name('sellers.add');
        Route::delete('/block-sellers/{blockSeller}', [PageBuilderController::class, 'removeBlockSeller'])->name('sellers.remove');
        Route::post('/blocks/{block}/sellers/reorder', [PageBuilderController::class, 'reorderBlockSellers'])->name('sellers.reorder');

        // ── Brand Strip — Brand picker ─────────────────────────────────────────────
        Route::get('/blocks/{block}/brands', [PageBuilderController::class, 'loadBlockBrands'])->name('blocks.brands.load');
        Route::post('/blocks/{block}/brands', [PageBuilderController::class, 'addBlockBrand'])->name('blocks.brands.add');
        Route::delete('/block-brands/{blockBrand}', [PageBuilderController::class, 'removeBlockBrand'])->name('block-brands.remove');
        Route::post('/blocks/{block}/brands/reorder', [PageBuilderController::class, 'reorderBlockBrands'])->name('blocks.brands.reorder');
    });

    // ─── Vendors ─────────────────────────────────────────────────────────────────

    Route::prefix('vendors')->name('vendors.')->middleware('admin.permission:vendors.view')->group(function () {
        Route::post('/datatable', [VendorController::class, 'datatable'])->name('datatable');
        Route::post('/bulk', [VendorController::class, 'bulkAction'])->name('bulk')->middleware('admin.permission:vendors.edit|vendors.suspend|vendors.payouts.hold');

        Route::get('/{vendor}/contracts', [VendorContractAcceptanceController::class, 'index'])->name('contracts.index');
        Route::get('/{vendor}/contracts/{contract}', [VendorContractAcceptanceController::class, 'show'])->name('contracts.show');

        Route::post('/documents/{document}/verify', [VendorController::class, 'verifyDocument'])->name('documents.verify')->middleware('admin.permission:vendors.documents.verify');
        Route::post('/documents/{document}/reject', [VendorController::class, 'rejectDocument'])->name('documents.reject')->middleware('admin.permission:vendors.documents.verify');

        Route::get('/', [VendorController::class, 'index'])->name('index');
        Route::get('/{vendor}', [VendorController::class, 'show'])->name('show');
        Route::put('/{vendor}', [VendorController::class, 'update'])->name('update')->middleware('admin.permission:vendors.edit');
        Route::put('/{vendor}/location', [VendorController::class, 'updateLocation'])->name('location.update')->middleware('admin.permission:vendors.edit');
        Route::put('/{vendor}/ship-to', [VendorController::class, 'updateShipTo'])->name('ship-to.update')->middleware('admin.permission:vendors.edit');
        Route::put('/{vendor}/loyalty-instore', VendorLoyaltyInstoreController::class)->name('loyalty-instore.update')->middleware('admin.permission:vendors.edit');

        Route::post('/{vendor}/approve', [VendorController::class, 'approve'])->name('approve')->middleware('admin.permission:vendors.approve');
        Route::post('/{vendor}/reject', [VendorController::class, 'reject'])->name('reject')->middleware('admin.permission:vendors.approve');
        Route::post('/{vendor}/resend-credentials', [VendorController::class, 'resendCredentials'])->name('resend-credentials')->middleware('admin.permission:vendors.edit');
        Route::post('/{vendor}/request-info', [VendorController::class, 'requestInfo'])->name('request-info')->middleware('admin.permission:vendors.edit');
        Route::post('/{vendor}/suspend', [VendorController::class, 'suspend'])->name('suspend')->middleware('admin.permission:vendors.suspend');
        Route::post('/{vendor}/reactivate', [VendorController::class, 'reactivate'])->name('reactivate')->middleware('admin.permission:vendors.suspend');
        Route::post('/{vendor}/blacklist', [VendorController::class, 'blacklist'])->name('blacklist')->middleware('admin.permission:vendors.blacklist');
        Route::post('/{vendor}/strikes', [VendorController::class, 'issueStrike'])->name('strikes.store')->middleware('admin.permission:vendors.strikes.issue');
        Route::post('/{vendor}/hold', [VendorController::class, 'placeHold'])->name('hold.place')->middleware('admin.permission:vendors.payouts.hold');
        Route::post('/{vendor}/release-hold', [VendorController::class, 'releaseHold'])->name('hold.release')->middleware('admin.permission:vendors.payouts.hold');
        Route::post('/{vendor}/assign-manager', [VendorController::class, 'assignManager'])->name('assign-manager')->middleware('admin.permission:vendors.edit');
        Route::patch('/{vendor}/account-manager', [VendorController::class, 'assignAccountManager'])->name('account-manager')->middleware('admin.permission:vendors.edit');
        Route::get('/{vendor}/documents', [VendorController::class, 'documents'])->name('documents.index');
        Route::post('/{vendor}/bank-accounts/{accountId}/verify', [VendorController::class, 'verifyBankAccount'])->name('bank-accounts.verify')->middleware('admin.permission:vendors.documents.verify');
        Route::get('/{vendor}/performance-data', [VendorController::class, 'performanceData'])->name('performance-data');
        Route::post('/{vendor}/notify', [VendorController::class, 'sendNotification'])->name('notify')->middleware('admin.permission:vendors.edit');

        Route::post('/{vendor}/team/{vendorAdmin}/deactivate', [VendorController::class, 'deactivateTeamMember'])->name('team.deactivate')->middleware('admin.permission:vendors.edit');
        Route::post('/{vendor}/team/{vendorAdmin}/reactivate', [VendorController::class, 'reactivateTeamMember'])->name('team.reactivate')->middleware('admin.permission:vendors.edit');

        Route::post('/{vendor}/lock', [VendorSectionLockController::class, 'lock'])->name('lock')->middleware('admin.permission:vendors.edit');
        Route::post('/{vendor}/unlock', [VendorSectionLockController::class, 'unlock'])->name('unlock')->middleware('admin.permission:vendors.edit');

        Route::get('/{vendor}/acquisition-agent', [VendorAcquisitionController::class, 'show'])->name('acquisition-agent.show')->middleware('admin.permission:acquisition_commissions.view');
        Route::post('/{vendor}/acquisition-agent', [VendorAcquisitionController::class, 'store'])->name('acquisition-agent.store')->middleware('admin.permission:acquisition_commissions.manage');
        Route::put('/{vendor}/acquisition-agent/{commission}', [VendorAcquisitionController::class, 'update'])->name('acquisition-agent.update')->middleware('admin.permission:acquisition_commissions.manage');
        Route::post('/{vendor}/acquisition-agent/{commission}/revoke', [VendorAcquisitionController::class, 'revoke'])->name('acquisition-agent.revoke')->middleware('admin.permission:acquisition_commissions.manage');
    });

    // ─── Vendor Acquisition Commissions ───────────────────────────────────────────
    Route::prefix('acquisition-commissions')->name('acquisition-commissions.')->middleware('admin.permission:acquisition_commissions.view')->group(function () {
        Route::post('/datatable', [VendorAcquisitionController::class, 'datatable'])->name('datatable');
        Route::get('/', [VendorAcquisitionController::class, 'index'])->name('index');
        Route::get('/vendors/search', [VendorAcquisitionController::class, 'searchVendors'])->name('vendors.search')->middleware('admin.permission:acquisition_commissions.manage');
    });

    // ─── Product link / QR commission discount (WS12 #24) ─────────────────────────
    Route::prefix('product-link-commission')->name('product-link-commission.')->middleware('admin.permission:product_link_commission.view')->group(function () {
        Route::get('/', [ProductLinkCommissionRuleController::class, 'index'])->name('index');
        Route::put('/{country}', [ProductLinkCommissionRuleController::class, 'update'])->name('update')->middleware('admin.permission:product_link_commission.manage');
        // M2-22: per-section rules (products and classified barcodes).
        Route::post('/{country}/sections', [ProductLinkCommissionRuleController::class, 'storeSection'])->name('sections.store')->middleware('admin.permission:product_link_commission.manage');
        Route::delete('/sections/{rule}', [ProductLinkCommissionRuleController::class, 'destroySection'])->name('sections.destroy')->middleware('admin.permission:product_link_commission.manage');
    });

    // ─── M2-20: Nawy promotion links (admin-promoted vendor store / product) + platform promotion fee ────
    Route::prefix('platform-promo-links')->name('platform-promo-links.')->middleware('admin.permission:platform_promo_links.view')->group(function () {
        Route::get('/', [PlatformPromoLinkController::class, 'index'])->name('index');
        Route::get('/subjects/search', [PlatformPromoLinkController::class, 'searchSubjects'])->name('subjects.search')->middleware('admin.permission:platform_promo_links.manage');
        Route::post('/', [PlatformPromoLinkController::class, 'store'])->name('store')->middleware('admin.permission:platform_promo_links.manage');
        Route::post('/fees/{country}', [PlatformPromoLinkController::class, 'storeFeeRule'])->name('fees.store')->middleware('admin.permission:platform_promotion_fees.manage');
        Route::delete('/fees/rules/{rule}', [PlatformPromoLinkController::class, 'destroyFeeRule'])->name('fees.destroy')->middleware('admin.permission:platform_promotion_fees.manage');
        Route::get('/{platformPromoLink}', [PlatformPromoLinkController::class, 'show'])->name('show');
        Route::get('/{platformPromoLink}/qr', [PlatformPromoLinkController::class, 'qr'])->name('qr');
        Route::post('/{platformPromoLink}/toggle', [PlatformPromoLinkController::class, 'toggle'])->name('toggle')->middleware('admin.permission:platform_promo_links.manage');
    });

    // ─── My Acquisition Commissions (agent self-view) ─────────────────────────────
    Route::prefix('my-acquisition-commissions')->name('my-acquisition-commissions.')->group(function () {
        Route::get('/', [VendorAcquisitionController::class, 'myCommissions'])->name('index');
        Route::get('/datatable', [VendorAcquisitionController::class, 'myDatatable'])->name('datatable');
    });

    // ─── Vendor Change Requests ────────────────────────────────────────────────
    Route::prefix('vendor-change-requests')->name('vendor-change-requests.')->middleware('admin.permission:vendor_change_requests.view')->group(function () {
        Route::post('/datatable', [VendorChangeRequestController::class, 'datatable'])->name('datatable');
    });
    Route::resource('vendor-change-requests', VendorChangeRequestController::class)
        ->only(['index', 'show'])
        ->middleware('admin.permission:vendor_change_requests.view');
    Route::post('vendor-change-requests/{changeRequest}/approve', [VendorChangeRequestController::class, 'approve'])
        ->name('vendor-change-requests.approve')
        ->middleware('admin.permission:vendor_change_requests.approve');
    Route::post('vendor-change-requests/{changeRequest}/reject', [VendorChangeRequestController::class, 'reject'])
        ->name('vendor-change-requests.reject')
        ->middleware('admin.permission:vendor_change_requests.approve');

    // ─── Vendor Product Certifications ──────────────────────────────────────────
    Route::prefix('vendor-product-certifications')->name('vendor-product-certifications.')->middleware('admin.permission:vendor_product_certifications.view')->group(function () {
        Route::get('/', [VendorProductCertificationController::class, 'index'])->name('index');
        Route::get('/{id}', [VendorProductCertificationController::class, 'show'])->name('show');
        Route::get('/{id}/download', [VendorProductCertificationController::class, 'download'])->name('download')->middleware('signed');
        Route::post('/bulk-approve', [VendorProductCertificationController::class, 'bulkApprove'])
            ->name('bulk-approve')
            ->middleware('admin.permission:vendor_product_certifications.approve');
        Route::post('/{id}/approve', [VendorProductCertificationController::class, 'approve'])
            ->name('approve')
            ->middleware('admin.permission:vendor_product_certifications.approve');
        Route::post('/{id}/reject', [VendorProductCertificationController::class, 'reject'])
            ->name('reject')
            ->middleware('admin.permission:vendor_product_certifications.approve');
    });

    // ─── Geography ───────────────────────────────────────────────────────────────

    Route::prefix('countries')->name('countries.')->middleware('admin.permission:countries.view')->group(function () {
        Route::post('/datatable', [CountryController::class, 'datatable'])->name('datatable');
        Route::get('/create', [CountryController::class, 'create'])->name('create');
        Route::post('/', [CountryController::class, 'store'])->name('store')->middleware('admin.permission:countries.edit');
        Route::get('/', [CountryController::class, 'index'])->name('index');
        Route::get('/{id}/edit', [CountryController::class, 'edit'])->name('edit');
        Route::put('/{id}', [CountryController::class, 'update'])->name('update')->middleware('admin.permission:countries.edit');
        Route::delete('/{id}', [CountryController::class, 'destroy'])->name('destroy')->middleware('admin.permission:countries.edit');
        Route::post('/{id}/launch', [CountryController::class, 'launch'])->name('launch')->middleware('admin.permission:countries.launch');
        Route::post('/{id}/revert-to-draft', [CountryController::class, 'revertToDraft'])->name('revert-to-draft')->middleware('admin.permission:countries.launch');
        Route::post('/{id}/deactivate', [CountryController::class, 'deactivate'])->name('deactivate')->middleware('admin.permission:countries.edit');
        Route::post('/{id}/reactivate', [CountryController::class, 'reactivate'])->name('reactivate')->middleware('admin.permission:countries.edit');
        // Shipping Settings
        Route::post('/{id}/shipping-settings', [CountryController::class, 'updateShippingSettings'])->name('shipping-settings.update')->middleware('admin.permission:countries.edit');
        // Category Overrides
        Route::post('/{id}/categories/datatable', [CountryController::class, 'categoryOverridesDatatable'])->name('categories.datatable');
        Route::post('/{id}/category-overrides', [CountryController::class, 'updateCategoryOverrides'])->name('category-overrides.update')->middleware('admin.permission:countries.edit');
    });

    // ─── Cities ─────────────────────────────────────────────────────────────────────────────
    Route::prefix('cities')->name('cities.')->middleware('admin.permission:cities.view')->group(function () {
        Route::post('/datatable', [CityController::class, 'datatable'])->name('datatable');
        Route::post('/bulk-import', [CityController::class, 'bulkImport'])->name('bulk-import')->middleware('admin.permission:cities.manage');
        Route::get('/create', [CityController::class, 'create'])->name('create');
        Route::post('/', [CityController::class, 'store'])->name('store')->middleware('admin.permission:cities.manage');
        Route::get('/', [CityController::class, 'index'])->name('index');
        Route::get('/{id}/edit', [CityController::class, 'edit'])->name('edit');
        Route::put('/{id}', [CityController::class, 'update'])->name('update')->middleware('admin.permission:cities.manage');
        Route::delete('/{id}', [CityController::class, 'destroy'])->name('destroy')->middleware('admin.permission:cities.manage');
    });

    // ─── Currencies ────────────────────────────────────────────────────────────────────────────
    Route::prefix('currencies')->name('currencies.')->middleware('admin.permission:currencies.view')->group(function () {
        Route::get('/', [CurrencyController::class, 'index'])->name('index');
        Route::get('/rates-table', [CurrencyController::class, 'ratesTable'])->name('rates-table');
        Route::post('/dispatch-update', [CurrencyController::class, 'dispatchUpdate'])->name('dispatch-update')->middleware('admin.permission:currencies.manage');
        Route::post('/refresh-rates', [CurrencyController::class, 'refreshRates'])->name('refresh-rates')->middleware('admin.permission:currencies.manage');
        Route::get('/{code}/edit', [CurrencyController::class, 'edit'])->name('edit');
        Route::put('/{code}', [CurrencyController::class, 'update'])->name('update')->middleware('admin.permission:currencies.manage');
        Route::patch('/{code}/rate', [CurrencyController::class, 'updateRate'])->name('update-rate')->middleware('admin.permission:currencies.manage');
        Route::post('/{code}/symbol-image', [CurrencyController::class, 'uploadSymbolImage'])->name('symbol-image.upload')->middleware('admin.permission:currencies.manage');
        Route::delete('/{code}/symbol-image', [CurrencyController::class, 'deleteSymbolImage'])->name('symbol-image.delete')->middleware('admin.permission:currencies.manage');
    });

    // ─── Coupons ─────────────────────────────────────────────────────────────────
    Route::prefix('coupons')->name('coupons.')->middleware('admin.permission:coupons.view')->group(function () {
        Route::get('/create', [CouponController::class, 'create'])->name('create');
        Route::get('/generate-code', [CouponController::class, 'generateCode'])->name('generate-code');
        Route::get('/search/customers', [CouponController::class, 'searchCustomers'])->name('search-customers');
        Route::get('/search/vendors', [CouponController::class, 'searchVendors'])->name('search-vendors');
        Route::get('/search/marketers', [CouponController::class, 'searchMarketers'])->name('search-marketers');
        Route::get('/search/products', [CouponController::class, 'searchProducts'])->name('search-products');
        Route::post('/datatable', [CouponController::class, 'datatable'])->name('datatable');
        Route::post('/bulk', [CouponController::class, 'bulkAction'])->name('bulk');
        Route::post('/clear-cache', [CouponController::class, 'clearCache'])->name('clear-cache');
        Route::get('/', [CouponController::class, 'index'])->name('index');
        Route::post('/', [CouponController::class, 'store'])->name('store');
        Route::get('/{coupon}/usages', [CouponController::class, 'usages'])->name('usages');
        Route::get('/{coupon}/usage-chart', [CouponController::class, 'usageChart'])->name('usage-chart');
        Route::get('/{coupon}/edit', [CouponController::class, 'edit'])->name('edit');
        Route::get('/{coupon}', [CouponController::class, 'show'])->name('show');
        Route::put('/{coupon}', [CouponController::class, 'update'])->name('update');
        Route::put('/{coupon}/toggle-active', [CouponController::class, 'toggleActive'])->name('toggle-active');
        Route::delete('/{coupon}', [CouponController::class, 'destroy'])->name('destroy');
    });

    // ─── Coupon Participation Invitations (client feature #3.2) ────────────────
    Route::prefix('coupon-participation-invitations')->name('coupon-participation-invitations.')->middleware('admin.permission:coupons.view')->group(function () {
        Route::get('/', [CouponParticipationInvitationController::class, 'index'])->name('index');
        Route::get('/create', [CouponParticipationInvitationController::class, 'create'])->name('create');
        Route::get('/coupon-details', [CouponParticipationInvitationController::class, 'couponDetails'])->name('coupon-details');
        Route::post('/', [CouponParticipationInvitationController::class, 'store'])->name('store')->middleware('admin.permission:coupons.edit');
        Route::get('/{invitation}', [CouponParticipationInvitationController::class, 'show'])->name('show');
        Route::post('/{invitation}/cancel', [CouponParticipationInvitationController::class, 'cancel'])->name('cancel')->middleware('admin.permission:coupons.edit');
        Route::post('/{invitation}/requests/{request}/approve', [CouponParticipationInvitationController::class, 'approveRequest'])->name('requests.approve')->middleware('admin.permission:coupons.edit');
        Route::post('/{invitation}/requests/{request}/reject', [CouponParticipationInvitationController::class, 'rejectRequest'])->name('requests.reject')->middleware('admin.permission:coupons.edit');
        Route::post('/{invitation}/requests/{request}/mark-paid', [CouponParticipationInvitationController::class, 'markRequestPaid'])->name('requests.mark-paid')->middleware('admin.permission:coupons.edit');
    });

    // ─── Vouchers ────────────────────────────────────────────────────────────────
    Route::prefix('vouchers')->name('vouchers.')->group(function () {
        Route::middleware('admin.permission:vouchers.create')->group(function () {
            Route::get('/create', [AdminVoucherController::class, 'create'])->name('create');
            Route::post('/', [AdminVoucherController::class, 'store'])->name('store');
            Route::post('/bulk-generate', [AdminVoucherController::class, 'bulkGenerate'])->name('bulk_generate');
        });
        Route::middleware('admin.permission:vouchers.view')->group(function () {
            Route::get('/', [AdminVoucherController::class, 'index'])->name('index');
            Route::match(['GET', 'POST'], '/datatable/data', [AdminVoucherController::class, 'datatable'])->name('datatable');
            Route::get('/{voucher}', [AdminVoucherController::class, 'show'])->name('show');
            Route::get('/{voucher}/barcode', [AdminVoucherController::class, 'barcode'])->name('barcode');
            Route::match(['GET', 'POST'], '/{voucher}/redemptions/data', [AdminVoucherController::class, 'redemptionsDatatable'])->name('redemptions.data');
            Route::get('/{voucher}/redemptions/export', [AdminVoucherController::class, 'exportRedemptions'])->name('export');
        });
        Route::middleware('admin.permission:vouchers.edit')->group(function () {
            Route::get('/{voucher}/edit', [AdminVoucherController::class, 'edit'])->name('edit');
            Route::put('/{voucher}', [AdminVoucherController::class, 'update'])->name('update');
            Route::patch('/{voucher}/toggle', [AdminVoucherController::class, 'toggle'])->name('toggle');
        });
        Route::delete('/{voucher}', [AdminVoucherController::class, 'destroy'])
            ->name('destroy')->middleware('admin.permission:vouchers.delete');
    });

    // ─── Cart Card Offers ──────────────────────────────────────────────────────────
    Route::prefix('cart-card-offers')->name('cart-card-offers.')->middleware('admin.permission:cart_card_offers.view')->group(function () {
        Route::get('/create', [CartCardOfferController::class, 'create'])->name('create');
        Route::post('/datatable', [CartCardOfferController::class, 'datatable'])->name('datatable');
        Route::get('/', [CartCardOfferController::class, 'index'])->name('index');
        Route::post('/', [CartCardOfferController::class, 'store'])->name('store');
        Route::get('/{cartCardOffer}/edit', [CartCardOfferController::class, 'edit'])->name('edit');
        Route::put('/{cartCardOffer}', [CartCardOfferController::class, 'update'])->name('update');
        Route::delete('/{cartCardOffer}', [CartCardOfferController::class, 'destroy'])->name('destroy');
    });

    // ─── Cart upsell of Nawy Options (M1-01) ───────────────────────────────────────
    Route::prefix('cart-upsell')->name('cart-upsell.')->middleware('admin.permission:cart_upsell.view')->group(function () {
        Route::get('/', [CartUpsellController::class, 'index'])->name('index');
        Route::get('/search-listings', [CartUpsellController::class, 'searchListings'])->name('search-listings');
        Route::middleware('admin.permission:cart_upsell.manage')->group(function () {
            Route::put('/settings/{country}', [CartUpsellController::class, 'saveSettings'])->name('settings');
            Route::post('/items', [CartUpsellController::class, 'storeItem'])->name('items.store');
            Route::put('/items/{item}', [CartUpsellController::class, 'updateItem'])->name('items.update');
            Route::delete('/items/{item}', [CartUpsellController::class, 'destroyItem'])->name('items.destroy');
            Route::post('/reorder', [CartUpsellController::class, 'reorder'])->name('reorder');
        });
    });

    // ─── Gift Cards ──────────────────────────────────────────────────────────────
    Route::prefix('gift-cards')->name('gift-cards.')->middleware('admin.permission:gift_cards.view')->group(function () {
        Route::get('/batches/create', [AdminGiftCardController::class, 'batchCreate'])->middleware('admin.permission:gift_cards.create')->name('batches.create');
        Route::post('/batches', [AdminGiftCardController::class, 'batchStore'])->middleware('admin.permission:gift_cards.create')->name('batches.store');
        Route::post('/batches/{batch}/datatable', [AdminGiftCardController::class, 'batchDatatable'])->name('batches.datatable');
        Route::post('/batches/{batch}/purchases/datatable', [AdminGiftCardController::class, 'purchasesDatatable'])->name('batches.purchases.datatable');
        Route::patch('/purchases/{purchase}/resend', [AdminGiftCardController::class, 'resendDelivery'])->middleware('admin.permission:gift_cards.edit')->name('purchases.resend');
        Route::post('/batches/{batch}/activate', [AdminGiftCardController::class, 'activateBatch'])->middleware('admin.permission:gift_cards.edit')->name('batches.activate');
        Route::delete('/batches/{batch}', [AdminGiftCardController::class, 'batchDestroy'])->middleware('admin.permission:gift_cards.edit')->name('batches.destroy'); // M2-25
        Route::get('/batches/{batch}/download-pins', [AdminGiftCardController::class, 'downloadPins'])->name('batches.download_pins');
        Route::get('/batches/{batch}/edit', [AdminGiftCardController::class, 'batchEdit'])->middleware('admin.permission:gift_cards.edit')->name('batches.edit');
        Route::put('/batches/{batch}', [AdminGiftCardController::class, 'batchUpdate'])->middleware('admin.permission:gift_cards.edit')->name('batches.update');
        Route::get('/batches/{batch}', [AdminGiftCardController::class, 'batchShow'])->name('batches.show');
        Route::get('/batches', [AdminGiftCardController::class, 'batchIndex'])->name('batches.index');
        Route::post('/expire-stale', [AdminGiftCardController::class, 'expireStale'])->middleware('admin.permission:gift_cards.edit')->name('expire-stale');
        Route::post('/{card}/activate', [AdminGiftCardController::class, 'activateCard'])->middleware('admin.permission:gift_cards.edit')->name('activate');
        Route::post('/{card}/adjust', [AdminGiftCardController::class, 'adjustBalance'])->middleware('admin.permission:gift_cards.edit')->name('adjust');
        Route::post('/{card}/block', [AdminGiftCardController::class, 'blockCard'])->middleware('admin.permission:gift_cards.edit')->name('block');
        Route::get('/{card}/barcode', [AdminGiftCardController::class, 'cardBarcode'])->name('barcode');
        Route::get('/{card}', [AdminGiftCardController::class, 'showCard'])->name('show');
        Route::post('/datatable', [AdminGiftCardController::class, 'datatable'])->name('datatable');
        Route::get('/', [AdminGiftCardController::class, 'cardIndex'])->name('index');
    });

    // ─── Support Tickets ──────────────────────────────────────────────────────────
    Route::prefix('support-tickets')->name('support-tickets.')->middleware('admin.permission:support.view')->group(function () {
        Route::post('/datatable', [SupportTicketController::class, 'datatable'])->name('datatable');
        Route::get('/', [SupportTicketController::class, 'index'])->name('index');
        Route::get('/{ticket}', [SupportTicketController::class, 'show'])->name('show');
        Route::post('/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('reply');
        Route::post('/{ticket}/assign', [SupportTicketController::class, 'assign'])->name('assign');
        Route::post('/{ticket}/assign-me', [SupportTicketController::class, 'assignMe'])->name('assign-me');
        Route::post('/{ticket}/update-status', [SupportTicketController::class, 'updateStatus'])->name('update-status');
        Route::post('/{ticket}/update-priority', [SupportTicketController::class, 'updatePriority'])->name('update-priority');
    });

    // ─── Disputes ─────────────────────────────────────────────────────────────────
    Route::prefix('disputes')->name('disputes.')->middleware('admin.permission:disputes.view')->group(function () {
        Route::post('/datatable', [DisputeController::class, 'datatable'])->name('datatable');
        Route::get('/', [DisputeController::class, 'index'])->name('index');
        Route::get('/{dispute}', [DisputeController::class, 'show'])->name('show');
        Route::post('/{dispute}/reply', [DisputeController::class, 'reply'])->name('reply');
        Route::post('/{dispute}/assign', [DisputeController::class, 'assign'])->name('assign');
        Route::post('/{dispute}/assign-me', [DisputeController::class, 'assignMe'])->name('assign-me');
        Route::post('/{dispute}/update-status', [DisputeController::class, 'updateStatus'])->name('update-status');
        Route::post('/{dispute}/resolve', [DisputeController::class, 'resolve'])->name('resolve');
    });

    // ─── Returns ─────────────────────────────────────────────────────────────────
    Route::prefix('returns')->name('returns.')->middleware('admin.permission:returns.view')->group(function () {
        Route::post('/datatable', [ReturnController::class, 'datatable'])->name('datatable');
        Route::get('/', [ReturnController::class, 'index'])->name('index');
        Route::get('/{returnRequest}', [ReturnController::class, 'show'])->name('show');
        Route::post('/{returnRequest}/approve', [ReturnController::class, 'approve'])->name('approve');
        Route::post('/{returnRequest}/schedule-pickup', [ReturnController::class, 'schedulePickup'])->name('schedule-pickup');
        Route::post('/{returnRequest}/mark-received', [ReturnController::class, 'markReceived'])->name('mark-received');
        Route::post('/{returnRequest}/inspect', [ReturnController::class, 'inspect'])->name('inspect');
        Route::post('/{returnRequest}/reject', [ReturnController::class, 'reject'])->name('reject');
    });

    // ─── Warranty Claims ─────────────────────────────────────────────────────────
    Route::prefix('warranty-claims')->name('warranty-claims.')->middleware('admin.permission:warranty_claims.view')->group(function () {
        Route::post('/datatable', [WarrantyClaimController::class, 'datatable'])->name('datatable');
        Route::get('/', [WarrantyClaimController::class, 'index'])->name('index');
        Route::get('/{claim}', [WarrantyClaimController::class, 'show'])->name('show');
        Route::post('/{claim}/status', [WarrantyClaimController::class, 'updateStatus'])->name('status');
        Route::post('/{claim}/resolve', [WarrantyClaimController::class, 'resolve'])->name('resolve');
        Route::post('/{claim}/messages', [WarrantyClaimController::class, 'addMessage'])->name('messages');
    });

    // ─── Warranty Purchases ─────────────────────────────────────────────────────
    Route::prefix('warranty-purchases')->name('warranty-purchases.')->middleware('admin.permission:warranty_plans.view')->group(function () {
        Route::post('/datatable', [WarrantyPurchaseController::class, 'datatableData'])->name('datatable');
        Route::get('/summary', [WarrantyPurchaseController::class, 'summary'])->name('summary');
        Route::get('/', [WarrantyPurchaseController::class, 'index'])->name('index');
        Route::get('/{warrantyPurchase}', [WarrantyPurchaseController::class, 'show'])->name('show');
    });

    // ─── Stop Impersonating (no extra permission required, just auth) ─────────────
    Route::post('/admins/stop-impersonating', [AdminController::class, 'stopImpersonating'])
        ->name('admins.stop-impersonating');

    // ─── Admins ───────────────────────────────────────────────────────────────────
    Route::prefix('admins')->name('admins.')->middleware('admin.permission:admins.view')->group(function () {
        Route::get('/search', [AdminController::class, 'search'])->name('search');
        Route::get('/create', [AdminController::class, 'create'])->name('create');
        Route::post('/datatable', [AdminController::class, 'datatable'])->name('datatable');
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/', [AdminController::class, 'store'])->name('store');
        Route::get('/{admin}/edit', [AdminController::class, 'edit'])->name('edit');
        Route::get('/{admin}/login-sessions', [AdminController::class, 'loginSessions'])->name('login-sessions');
        Route::post('/{admin}/reset-password', [AdminController::class, 'resetPassword'])->name('reset-password');
        Route::post('/{admin}/resend-credentials', [AdminController::class, 'resendCredentials'])->name('resend-credentials')->middleware('admin.permission:admins.edit');
        Route::post('/{admin}/impersonate', [AdminController::class, 'impersonate'])->name('impersonate');
        Route::post('/{admin}/toggle-status', [AdminController::class, 'toggleStatus'])->name('toggle-status');
        Route::put('/{admin}', [AdminController::class, 'update'])->name('update');
        Route::delete('/{admin}', [AdminController::class, 'destroy'])->name('destroy');
    });

    // ─── Roles ────────────────────────────────────────────────────────────────────
    Route::prefix('roles')->name('roles.')->middleware('admin.permission:roles.view')->group(function () {
        Route::get('/permissions', [RoleController::class, 'permissions'])->name('permissions');
        Route::get('/create', [RoleController::class, 'create'])->name('create');
        Route::post('/datatable', [RoleController::class, 'datatable'])->name('datatable');
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });

    // ─── Customers ───────────────────────────────────────────────────────────────
    Route::prefix('customers')->name('customers.')->middleware('admin.permission:customers.view')->group(function () {
        Route::post('/datatable', [CustomerController::class, 'datatable'])->name('datatable');
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/{customer}/export', [CustomerController::class, 'exportData'])->name('export');
        Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
        Route::post('/{customer}/suspend', [CustomerController::class, 'suspend'])->name('suspend');
        Route::post('/{customer}/ban', [CustomerController::class, 'ban'])->name('ban');
        Route::post('/{customer}/reactivate', [CustomerController::class, 'reactivate'])->name('reactivate');
        Route::post('/{customer}/adjust-loyalty', [CustomerController::class, 'adjustLoyaltyPoints'])->name('adjust-loyalty');
        Route::post('/{customer}/orders/datatable', [CustomerController::class, 'orders'])->name('orders.datatable');
        Route::post('/{customer}/send-notification', [CustomerController::class, 'sendNotification'])->name('send-notification');
        Route::post('/{customer}/regenerate-qr', [CustomerController::class, 'regenerateQrCode'])->name('regenerate-qr');
        Route::get('/{customer}/notifications', [AdminNotificationController::class, 'customerNotifications'])->name('notifications')
            ->middleware('admin.permission:notifications.view');
        Route::post('/{customer}/devices/revoke-all', [CustomerController::class, 'revokeAllDevices'])->name('devices.revoke-all')
            ->middleware('admin.permission:customers.edit');
        Route::post('/{customer}/wallet/transactions/datatable', [CustomerController::class, 'walletTransactions'])->name('wallet.transactions.datatable');
        Route::post('/{customer}/wallet/adjust', [CustomerController::class, 'adjustWallet'])->name('wallet.adjust')
            ->middleware('admin.permission:wallet.manual_adjust');
        Route::post('/{customer}/referrals/datatable', [CustomerController::class, 'referralsDatatable'])->name('referrals.datatable');
    });

    // ─── M1-02 In-store purchases + loyalty ──────────────────────────────────────
    Route::get('/customers/{customer}/loyalty', [CustomerLoyaltyController::class, 'show'])->name('customers.loyalty')->middleware('admin.permission:customers.view|loyalty.view');
    Route::post('/customers/{customer}/loyalty/adjust', [CustomerLoyaltyController::class, 'adjust'])->name('customers.loyalty.adjust')->middleware('admin.permission:loyalty.adjust');
    Route::prefix('stores')->name('stores.')->middleware('admin.permission:stores.view')->group(function () {
        Route::get('/', [StoreController::class, 'index'])->name('index');
        Route::get('/create', [StoreController::class, 'create'])->name('create')->middleware('admin.permission:stores.manage');
        Route::post('/', [StoreController::class, 'store'])->name('store')->middleware('admin.permission:stores.manage');
        Route::get('/{store}/edit', [StoreController::class, 'edit'])->name('edit')->middleware('admin.permission:stores.manage');
        Route::put('/{store}', [StoreController::class, 'update'])->name('update')->middleware('admin.permission:stores.manage');
    });
    Route::prefix('store-staff')->name('store-staff.')->middleware('admin.permission:store_staff.manage')->group(function () {
        Route::get('/', [StoreStaffController::class, 'index'])->name('index');
        Route::get('/create', [StoreStaffController::class, 'create'])->name('create');
        Route::post('/', [StoreStaffController::class, 'store'])->name('store');
        Route::get('/{storeStaff}/edit', [StoreStaffController::class, 'edit'])->name('edit');
        Route::put('/{storeStaff}', [StoreStaffController::class, 'update'])->name('update');
    });
    Route::prefix('loyalty')->name('loyalty.')->middleware('admin.permission:loyalty.view|loyalty.settings')->group(function () {
        Route::get('/', [LoyaltyProgramController::class, 'index'])->name('index');
        Route::put('/programs/{country}', [LoyaltyProgramController::class, 'update'])->name('update')->middleware('admin.permission:loyalty.settings');
        Route::put('/programs/{country}/tiers', [LoyaltyProgramController::class, 'updateTiers'])->name('tiers.update')->middleware('admin.permission:loyalty.settings');
        Route::post('/programs/{country}/rules', [LoyaltyProgramController::class, 'storeRule'])->name('rules.store')->middleware('admin.permission:loyalty.settings');
        Route::put('/rules/{rule}', [LoyaltyProgramController::class, 'updateRule'])->name('rules.update')->middleware('admin.permission:loyalty.settings');
        Route::delete('/rules/{rule}', [LoyaltyProgramController::class, 'destroyRule'])->name('rules.destroy')->middleware('admin.permission:loyalty.settings');
    });
    Route::get('/pos-reports', [PosReportController::class, 'index'])->name('pos-reports.index')->middleware('admin.permission:pos_reports.view');
    Route::get('/pos-reports/sales/{sale}', [PosReportController::class, 'sale'])->name('pos-reports.sale')->middleware('admin.permission:pos_reports.view|stores.view');

    // ─── Wishlist Overview (read-only) ────────────────────────────────────────
    Route::prefix('wishlist')->name('wishlist.')->middleware('admin.permission:wishlists.view')->group(function () {
        Route::post('/datatable', [WishlistOverviewController::class, 'datatable'])->name('datatable');
        Route::get('/', [WishlistOverviewController::class, 'index'])->name('index');
        Route::get('/groups/{groupId}', [WishlistOverviewController::class, 'show'])->name('show');
    });

    // ─── Notification Management (platform-wide) ─────────────────────────────
    // NOTE: prefixed "notification-management" rather than "notifications" to avoid
    // colliding with the shared per-admin bell-dropdown routes registered above
    // (admin.notifications.index/recent/unread/...).
    Route::prefix('notification-management')->name('notification-management.')
        ->middleware('admin.permission:notifications.view')
        ->group(function () {
            Route::get('/', [AdminNotificationController::class, 'index'])->name('index');
            Route::post('/datatable', [AdminNotificationController::class, 'datatable'])->name('datatable');
            Route::get('/send', [AdminNotificationController::class, 'create'])->name('send')
                ->middleware('admin.permission:notifications.send');
            Route::post('/send', [AdminNotificationController::class, 'sendManual'])->name('send.store')
                ->middleware('admin.permission:notifications.send');
        });

    // ─── Banners ──────────────────────────────────────────────────────────────────
    Route::prefix('banners')->name('banners.')->middleware('admin.permission:banners.view')->group(function () {
        Route::post('/datatable', [BannerController::class, 'datatable'])->name('datatable');
        Route::get('/placements', [BannerController::class, 'placements'])->name('placements');
        Route::get('/marketers-search', [BannerController::class, 'marketersSearch'])->name('marketers-search');
        Route::get('/create', [BannerController::class, 'create'])->name('create');
        Route::post('/', [BannerController::class, 'store'])->name('store');
        Route::get('/', [BannerController::class, 'index'])->name('index');
        Route::get('/{banner}/edit', [BannerController::class, 'edit'])->name('edit');
        Route::put('/{banner}', [BannerController::class, 'update'])->name('update');
        Route::delete('/{banner}', [BannerController::class, 'destroy'])->name('destroy');
        Route::post('/{banner}/duplicate', [BannerController::class, 'duplicate'])->name('duplicate');
        Route::post('/{banner}/upload-image', [BannerController::class, 'uploadImage'])->name('upload-image');
        Route::delete('/image', [BannerController::class, 'deleteImage'])->name('delete-image');
        Route::post('/bulk', [BannerController::class, 'bulk'])->name('bulk');
    });

    // ─── Ad Campaigns ──────────────────────────────────────────────────────────────
    Route::prefix('ad-campaigns')->name('ad-campaigns.')->middleware('admin.permission:ad_campaigns.view')->group(function () {
        Route::post('/datatable', [AdCampaignController::class, 'datatable'])->name('datatable');
        Route::get('/fraud', [AdCampaignController::class, 'fraudAlerts'])->name('fraud');
        Route::post('/fraud/datatable', [AdCampaignController::class, 'fraudDatatable'])->name('fraud.datatable');
        Route::post('/fraud/{pattern}/block', [AdCampaignController::class, 'blockFraudPattern'])->name('fraud.block');
        Route::get('/listings/vendor-search/{campaign}', [AdCampaignController::class, 'searchVendorListings'])->name('listings.vendor-search');
        Route::get('/listings/admin-search', [AdCampaignController::class, 'searchAdminListings'])->name('listings.admin-search');
        Route::get('/', [AdCampaignController::class, 'index'])->name('index');
        Route::get('/{campaign}', [AdCampaignController::class, 'show'])->name('show');
        Route::post('/{campaign}/approve', [AdCampaignController::class, 'approve'])->name('approve');
        Route::post('/{campaign}/reject', [AdCampaignController::class, 'reject'])->name('reject');
        Route::post('/{campaign}/pause', [AdCampaignController::class, 'pauseCampaign'])->name('pause');
        Route::post('/{campaign}/resume', [AdCampaignController::class, 'resumeCampaign'])->name('resume');
        Route::post('/{campaign}/products/datatable', [AdCampaignController::class, 'productsDatatable'])->name('products.datatable');
        Route::post('/{campaign}/products', [AdCampaignController::class, 'storeProduct'])->name('products.store');
        Route::delete('/{campaign}/products/{product}', [AdCampaignController::class, 'destroyProduct'])->name('products.destroy');
    });

    // ── Marketer Management ────────────────────────────────────────────────
    Route::prefix('marketer-ad-packages')->name('marketer-ad-packages.')->group(function () {
        Route::middleware('admin.permission:marketers.view')->group(function () {
            Route::get('/', [MarketerAdPackageController::class, 'index'])->name('index');
            Route::get('/subscriptions/{subscription}/proof', [MarketerAdPackageController::class, 'proof'])->name('proof');
        });
        Route::middleware('admin.permission:marketers.manage')->group(function () {
            Route::get('/create', [MarketerAdPackageController::class, 'create'])->name('create');
            Route::post('/', [MarketerAdPackageController::class, 'store'])->name('store');
            Route::post('/subscriptions/{subscription}/approve', [MarketerAdPackageController::class, 'approve'])->name('approve');
            Route::post('/subscriptions/{subscription}/reject', [MarketerAdPackageController::class, 'reject'])->name('reject');
            Route::get('/{marketerAdPackage}/edit', [MarketerAdPackageController::class, 'edit'])->name('edit');
            Route::put('/{marketerAdPackage}', [MarketerAdPackageController::class, 'update'])->name('update');
            Route::delete('/{marketerAdPackage}', [MarketerAdPackageController::class, 'destroy'])->name('destroy');
        });
    });

    Route::prefix('marketers')->name('marketers.')->middleware('admin.permission:marketers.view')->group(function () {
        Route::get('/', [MarketerController::class, 'index'])->name('index');
        Route::post('/', [MarketerController::class, 'store'])
            ->name('store')->middleware('admin.permission:marketers.manage');
        Route::get('/{marketer}', [MarketerController::class, 'show'])->name('show');
        Route::post('/{marketer}/approve', [MarketerController::class, 'approve'])
            ->name('approve')->middleware('admin.permission:marketers.manage');
        Route::post('/{marketer}/reject', [MarketerController::class, 'reject'])
            ->name('reject')->middleware('admin.permission:marketers.manage');
        Route::post('/{marketer}/suspend', [MarketerController::class, 'suspend'])
            ->name('suspend')->middleware('admin.permission:marketers.manage');
        Route::post('/{marketer}/activate', [MarketerController::class, 'activate'])
            ->name('activate')->middleware('admin.permission:marketers.manage');
        Route::put('/{marketer}/profile', [MarketerController::class, 'updateProfile'])
            ->name('profile.update')->middleware('admin.permission:marketers.manage');
        Route::post('/{marketer}/category-commissions', [MarketerController::class, 'storeCategoryCommission'])
            ->name('category-commissions.store')->middleware('admin.permission:marketers.manage');
        Route::delete('/{marketer}/category-commissions/{commission}', [MarketerController::class, 'destroyCategoryCommission'])
            ->name('category-commissions.destroy')->middleware('admin.permission:marketers.manage');

        Route::get('/{marketer}/contract', [MarketerContractController::class, 'show'])
            ->name('contract.show');
        Route::post('/{marketer}/contract/upload', [MarketerContractController::class, 'upload'])
            ->name('contract.upload')->middleware('admin.permission:marketers.manage');
        Route::post('/{marketer}/contract/required', [MarketerContractController::class, 'toggleRequired'])
            ->name('contract.required')->middleware('admin.permission:marketers.manage');
        Route::get('/{marketer}/contract/acceptances', [MarketerContractController::class, 'acceptances'])
            ->name('contract.acceptances');
        Route::get('/{marketer}/contract/versions/{version}/download', [MarketerContractController::class, 'download'])
            ->name('contract.download');
        Route::get('/{marketer}/collaboration-contracts/{contract}', [MarketerCollaborationContractController::class, 'show'])
            ->name('collaboration-contracts.show');
        Route::get('/{marketer}/collaboration-contracts/{contract}/file', [MarketerCollaborationContractController::class, 'file'])
            ->name('collaboration-contracts.file');

        Route::post('/{marketer}/job-categories/sync', [MarketerController::class, 'syncJobCategories'])
            ->name('job-categories.sync')->middleware('admin.permission:marketers.manage');

        Route::post('/{marketer}/exclusive-contracts', [ExclusiveContractController::class, 'store'])
            ->name('exclusive-contracts.store')->middleware('admin.permission:marketers.manage');
        Route::get('/{marketer}/exclusive-contracts/{exclusiveContract}/file', [ExclusiveContractController::class, 'download'])
            ->name('exclusive-contracts.download')->middleware('admin.permission:marketers.view');
        Route::put('/{marketer}/exclusive-contracts/{exclusiveContract}', [ExclusiveContractController::class, 'update'])
            ->name('exclusive-contracts.update')->middleware('admin.permission:marketers.manage');
        Route::delete('/{marketer}/exclusive-contracts/{exclusiveContract}', [ExclusiveContractController::class, 'destroy'])
            ->name('exclusive-contracts.destroy')->middleware('admin.permission:marketers.manage');
    });

    // ── Marketer Listings (approve/reject workflow) ────────────────────────
    Route::prefix('marketer-listings')->name('marketer-listings.')->middleware('admin.permission:marketers.view')->group(function () {
        Route::get('/', [MarketerListingController::class, 'index'])->name('index');
        Route::get('/{listing}', [MarketerListingController::class, 'show'])->name('show');
        Route::post('/{listing}/approve', [MarketerListingController::class, 'approve'])
            ->name('approve')->middleware('admin.permission:marketers.manage');
        Route::post('/{listing}/reject', [MarketerListingController::class, 'reject'])
            ->name('reject')->middleware('admin.permission:marketers.manage');
    });

    // ── Marketer Jobs (lookup CRUD) ────────────────────────────────────────
    // ─── M2-02: marketer challenges (tiered rewards) + homepage featured marketers ───
    Route::prefix('marketer-challenges')->name('marketer-challenges.')->middleware('admin.permission:marketer_challenges.view')->group(function () {
        Route::get('/', [MarketerChallengeController::class, 'index'])->name('index');
        Route::post('/', [MarketerChallengeController::class, 'store'])->name('store')->middleware('admin.permission:marketer_challenges.manage');
        Route::post('/featured', [MarketerChallengeController::class, 'storeFeatured'])->name('featured.store')->middleware('admin.permission:marketer_challenges.manage');
        Route::delete('/featured/{featured}', [MarketerChallengeController::class, 'destroyFeatured'])->name('featured.destroy')->middleware('admin.permission:marketer_challenges.manage');
        Route::get('/{marketerChallenge}', [MarketerChallengeController::class, 'show'])->name('show');
        Route::put('/{marketerChallenge}', [MarketerChallengeController::class, 'update'])->name('update')->middleware('admin.permission:marketer_challenges.manage');
        Route::post('/{marketerChallenge}/activate', [MarketerChallengeController::class, 'activate'])->name('activate')->middleware('admin.permission:marketer_challenges.manage');
        Route::post('/{marketerChallenge}/cancel', [MarketerChallengeController::class, 'cancel'])->name('cancel')->middleware('admin.permission:marketer_challenges.manage');
        Route::post('/{marketerChallenge}/settle', [MarketerChallengeController::class, 'settle'])->name('settle')->middleware('admin.permission:marketer_challenges.settle');
    });

    Route::prefix('marketer-jobs')->name('marketer-jobs.')->middleware('admin.permission:marketers.view')->group(function () {
        Route::get('/', [MarketerJobController::class, 'index'])->name('index');
        Route::post('/', [MarketerJobController::class, 'store'])
            ->name('store')->middleware('admin.permission:marketers.manage');
        Route::get('/{marketerJob}/edit', [MarketerJobController::class, 'edit'])->name('edit');
        Route::put('/{marketerJob}', [MarketerJobController::class, 'update'])
            ->name('update')->middleware('admin.permission:marketers.manage');
        Route::post('/{marketerJob}/toggle-active', [MarketerJobController::class, 'toggleActive'])
            ->name('toggle-active')->middleware('admin.permission:marketers.manage');
        Route::delete('/{marketerJob}', [MarketerJobController::class, 'destroy'])
            ->name('destroy')->middleware('admin.permission:marketers.manage');
        Route::post('/{marketerJob}/category-types/sync', [MarketerJobController::class, 'syncCategoryTypes'])
            ->name('category-types.sync')->middleware('admin.permission:marketers.manage');
    });

    // ─── Marketer Campaigns ────────────────────────────────────────────────────────
    Route::prefix('marketer-campaigns')->name('marketer-campaigns.')->middleware('admin.permission:marketer_campaigns.view')->group(function () {
        Route::get('/', [MarketerCampaignController::class, 'index'])->name('index');
        Route::get('/financials', [MarketerCampaignController::class, 'financials'])->name('financials');
        Route::get('/search-listings', [MarketerCampaignController::class, 'searchVendorListings'])->name('search-listings')
            ->middleware('admin.permission:marketer_campaigns.create');
        Route::get('/create', [MarketerCampaignController::class, 'create'])->name('create')
            ->middleware('admin.permission:marketer_campaigns.create');
        Route::post('/', [MarketerCampaignController::class, 'store'])->name('store')
            ->middleware('admin.permission:marketer_campaigns.create');
        Route::get('/{marketerCampaign}', [MarketerCampaignController::class, 'show'])->name('show');
        Route::post('/{marketerCampaign}/approve', [MarketerCampaignController::class, 'approve'])->name('approve');
        Route::post('/{marketerCampaign}/reject', [MarketerCampaignController::class, 'reject'])->name('reject');
        Route::post('/{marketerCampaign}/invite-marketers', [MarketerCampaignController::class, 'inviteMarketers'])->name('invite-marketers')
            ->middleware('admin.permission:marketer_campaigns.create');
        Route::patch('/{marketerCampaign}/samples/{sample}', [MarketerCampaignController::class, 'updateSampleStatus'])->name('samples.update');
        Route::post('/{marketerCampaign}/invitations/{invitation}/resend-whatsapp', [MarketerCampaignController::class, 'resendInvitationWhatsApp'])->name('invitations.resend-whatsapp')
            ->middleware('admin.permission:marketer_campaigns.approve');
        Route::post('/{marketerCampaign}/approve-request', [MarketerCampaignController::class, 'approveRequest'])->name('approve-request')
            ->middleware('admin.permission:marketer_campaigns.approve');
    });

    // ─── Marketing Fees (fixed per country, variable per country x category x type) ───
    Route::prefix('marketing-fees')->name('marketing-fees.')->middleware('admin.permission:marketer_commission_settings.view')->group(function () {
        Route::get('/', [MarketingFeeController::class, 'index'])->name('index');
        Route::get('/categories', [MarketingFeeController::class, 'searchCategories'])->name('categories');
        Route::get('/report/export', [MarketingFeeController::class, 'exportReport'])->name('report.export');
        Route::post('/calculate', [MarketingFeeController::class, 'calculate'])->name('calculate');
        Route::middleware('admin.permission:marketer_fee_settings.edit')->group(function () {
            Route::post('/fixed', [MarketingFeeController::class, 'updateFixed'])->name('update-fixed');
            Route::post('/variable', [MarketingFeeController::class, 'updateVariable'])->name('update-variable');
            Route::post('/vertical', [MarketingFeeController::class, 'updateVertical'])->name('update-vertical');
            Route::delete('/variable/{setting}', [MarketingFeeController::class, 'destroyVariable'])->name('destroy-variable');
        });
    });

    // ─── Marketer Settings (Commission & Fees) ────────────────────────────────────
    Route::prefix('marketer-settings')->name('marketer-settings.')->middleware('admin.permission:marketer_commission_settings.view')->group(function () {
        Route::get('/', [MarketerSettingsController::class, 'index'])->name('index');
        Route::post('/influencer-defaults', [MarketerSettingsController::class, 'updateInfluencerDefaults'])->name('influencer-defaults.update');
        Route::post('/influencer-overrides', [MarketerSettingsController::class, 'storeInfluencerOverride'])->name('influencer-overrides.store');
        Route::delete('/influencer-overrides/{override}', [MarketerSettingsController::class, 'destroyInfluencerOverride'])->name('influencer-overrides.destroy');
        Route::post('/commission-fees', [MarketerSettingsController::class, 'updateCommissionFees'])->name('commission-fees.update');
        Route::post('/general', [MarketerSettingsController::class, 'updateGeneral'])->name('general.update');
    });

    // ─── Ad Slots ──────────────────────────────────────────────────────────────────
    Route::prefix('ad-slots')->name('ad-slots.')->middleware('admin.permission:ad_slots.view')->group(function () {
        Route::post('/datatable', [AdSlotController::class, 'datatable'])->name('datatable');
        Route::get('/create', [AdSlotController::class, 'create'])->name('create');
        Route::post('/', [AdSlotController::class, 'store'])->name('store');
        Route::get('/', [AdSlotController::class, 'index'])->name('index');
        Route::get('/{adSlot}/bookings', [AdSlotController::class, 'bookings'])->name('bookings');
        Route::get('/{adSlot}/edit', [AdSlotController::class, 'edit'])->name('edit');
        Route::put('/{adSlot}', [AdSlotController::class, 'update'])->name('update');
        Route::delete('/{adSlot}', [AdSlotController::class, 'destroy'])->name('destroy');
    });

    // ─── Paid Ad Bookings ──────────────────────────────────────────────────────────
    Route::prefix('paid-ad-bookings')->name('paid-ad-bookings.')->middleware('admin.permission:ad_bookings.view')->group(function () {
        Route::post('/datatable', [PaidAdBookingController::class, 'datatable'])->name('datatable');
        Route::post('/creatives/{paidAdCreative}/review', [PaidAdBookingController::class, 'reviewCreative'])->name('creatives.review');
        Route::get('/', [PaidAdBookingController::class, 'index'])->name('index');
        Route::get('/{paidAdBooking}', [PaidAdBookingController::class, 'show'])->name('show');
        Route::post('/{paidAdBooking}/approve', [PaidAdBookingController::class, 'approve'])->name('approve');
        Route::post('/{paidAdBooking}/reject', [PaidAdBookingController::class, 'reject'])->name('reject');
        Route::post('/{paidAdBooking}/mark-offline-paid', [PaidAdBookingController::class, 'markOfflinePaid'])->name('mark-offline-paid');
        Route::post('/{paidAdBooking}/reject-offline-payment', [PaidAdBookingController::class, 'rejectOfflinePayment'])->name('reject-offline-payment');
    });

    // ─── Vendor Applications Queue ────────────────────────────────────────────────
    Route::prefix('vendor-applications')->name('vendor-applications.')->middleware('admin.permission:vendors.view')->group(function () {
        Route::post('/datatable', [VendorApplicationController::class, 'datatable'])->name('datatable');
        Route::post('/documents/{document}/verify', [VendorApplicationController::class, 'verifyDocument'])->name('documents.verify');
        Route::post('/documents/{document}/reject', [VendorApplicationController::class, 'rejectDocument'])->name('documents.reject');
        Route::get('/', [VendorApplicationController::class, 'index'])->name('index');
        Route::get('/{vendor}', [VendorApplicationController::class, 'show'])->name('show');
        Route::post('/{vendor}/start-review', [VendorApplicationController::class, 'startReview'])->name('start-review');
        Route::post('/{vendor}/assign-me', [VendorApplicationController::class, 'assignMe'])->name('assign-me');
        Route::post('/{vendor}/approve', [VendorApplicationController::class, 'approve'])->name('approve');
        Route::post('/{vendor}/reject', [VendorApplicationController::class, 'reject'])->name('reject');
        Route::post('/{vendor}/request-info', [VendorApplicationController::class, 'requestMoreInfo'])->name('request-info');
    });

    // ─── Reviews ──────────────────────────────────────────────────────────────────
    Route::prefix('reviews')->name('reviews.')->middleware('admin.permission:reviews.view')->group(function () {
        Route::post('/datatable', [ReviewController::class, 'datatable'])->name('datatable');
        Route::post('/bulk-action', [ReviewController::class, 'bulkAction'])->name('bulk-action');
        Route::post('/vendor-replies/{reply}/hide', [ReviewController::class, 'hideVendorReply'])->name('vendor-replies.hide');
        Route::post('/vendor-replies/{reply}/show', [ReviewController::class, 'showVendorReply'])->name('vendor-replies.show');
        Route::get('/', [ReviewController::class, 'index'])->name('index');
        Route::get('/{review}', [ReviewController::class, 'show'])->name('show');
        Route::post('/{review}/approve', [ReviewController::class, 'approve'])->name('approve');
        Route::post('/{review}/reject', [ReviewController::class, 'reject'])->name('reject');
        Route::delete('/{review}', [ReviewController::class, 'delete'])->name('delete');
    });

    // ─── Transactions & Finance ───────────────────────────────────────────────────
    Route::prefix('transactions')->name('transactions.')->middleware('admin.permission:transactions.view')->group(function () {
        Route::post('/datatable', [TransactionController::class, 'datatable'])->name('datatable');
        // Refund sub-routes BEFORE the /{transaction} wildcard
        Route::get('/refunds', [TransactionController::class, 'refundIndex'])->name('refunds.index');
        Route::post('/refunds/datatable', [TransactionController::class, 'refundDatatable'])->name('refunds.datatable');
        Route::post('/refunds/{refund}/approve', [TransactionController::class, 'approveRefund'])->name('refunds.approve');
        Route::post('/refunds/{refund}/reject', [TransactionController::class, 'rejectRefund'])->name('refunds.reject');
        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::get('/{transaction}', [TransactionController::class, 'show'])->name('show');
        Route::post('/{transaction}/confirm-bank-transfer', [TransactionController::class, 'confirmBankTransfer'])->name('confirm-bank-transfer')->middleware('admin.permission:transactions.edit');
        Route::post('/{transaction}/reject-offline-payment', [TransactionController::class, 'rejectOfflinePayment'])->name('reject-offline-payment')->middleware('admin.permission:transactions.edit');
    });

    // ─── Ledger ───────────────────────────────────────────────────────────────────
    Route::prefix('ledger')->name('ledger.')->middleware('admin.permission:ledger.view')->group(function () {
        Route::post('/datatable', [LedgerController::class, 'datatable'])->name('datatable');
        Route::get('/transaction-group/{groupId}', [LedgerController::class, 'transactionGroup'])->name('transaction-group');
        Route::get('/', [LedgerController::class, 'index'])->name('index');
    });

    // ─── Settings ─────────────────────────────────────────────────────────────
    Route::prefix('settings')->name('settings.')->middleware('admin.permission:settings.view')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::get('/group/{category}', [SettingsController::class, 'getGroup'])->name('group');
        Route::post('/group/{category}', [SettingsController::class, 'saveGroup'])->name('save')->middleware('admin.permission:settings.edit');
        Route::post('/reset', [SettingsController::class, 'reset'])->name('reset')->middleware('admin.permission:settings.edit');
        Route::post('/clear-cache', [SettingsController::class, 'clearCache'])->name('clear-cache')->middleware('admin.permission:settings.edit');
        Route::post('/test-email', [MailTestController::class, 'send'])->name('test-email')->middleware(['admin.permission:settings.edit', 'throttle:6,1']);
    });

    // ─── Newsletter ───────────────────────────────────────────────────────────
    Route::prefix('newsletter')->name('newsletter.')->middleware('admin.permission:newsletter.view')->group(function () {
        Route::get('/', [NewsletterController::class, 'index'])->name('index');
        Route::post('/datatable', [NewsletterController::class, 'datatable'])->name('datatable');
        Route::get('/export', [NewsletterController::class, 'export'])->name('export');
        Route::delete('/{subscriber}', [NewsletterController::class, 'destroy'])->name('destroy')->middleware('admin.permission:newsletter.manage');
    });

    // ─── Footer Settings ──────────────────────────────────────────────────────
    Route::prefix('footer-settings')->name('footer-settings.')->middleware('admin.permission:footer_settings.manage')->group(function () {
        Route::get('/', [FooterSettingsController::class, 'index'])->name('index');
        Route::post('/', [FooterSettingsController::class, 'store'])->name('store');
        Route::put('/{footerLink}', [FooterSettingsController::class, 'update'])->name('update');
        Route::delete('/{footerLink}', [FooterSettingsController::class, 'destroy'])->name('destroy');
        Route::post('/{footerLink}/toggle-active', [FooterSettingsController::class, 'toggleActive'])->name('toggle-active');
    });

    // ─── Portal Content ───────────────────────────────────────────────────────
    Route::prefix('portal-content')->name('portal-content.')->middleware('admin.permission:portal_content.view')->group(function () {
        Route::get('/', [PortalContentController::class, 'index'])->name('index');
        Route::get('/{country}/{pageKey}', [PortalContentController::class, 'page'])->name('page');
        Route::post('/{country}/{pageKey}', [PortalContentController::class, 'save'])->name('save')->middleware('admin.permission:portal_content.edit');
        // Legacy (pre per-country) URLs: GET redirects to the first active country, POST kept as alias.
        Route::get('/{pageKey}', [PortalContentController::class, 'legacyPage'])->name('legacy.page');
        Route::post('/{pageKey}', [PortalContentController::class, 'legacySave'])->name('legacy.save')->middleware('admin.permission:portal_content.edit');
    });

    // ─── FAQs ─────────────────────────────────────────────────────────────────
    Route::prefix('faqs')->name('faqs.')->middleware('admin.permission:faqs.view')->group(function () {
        Route::post('/reorder', [FaqController::class, 'reorder'])->name('reorder');
        Route::get('/', [FaqController::class, 'index'])->name('index');
        Route::post('/', [FaqController::class, 'store'])->name('store')->middleware('admin.permission:faqs.create');
        Route::put('/{faq}', [FaqController::class, 'update'])->name('update')->middleware('admin.permission:faqs.edit');
        Route::delete('/{faq}', [FaqController::class, 'destroy'])->name('destroy')->middleware('admin.permission:faqs.delete');
        Route::post('/{faq}/toggle', [FaqController::class, 'toggleActive'])->name('toggle')->middleware('admin.permission:faqs.edit');
    });

    // ─── Static Pages (About Us, Terms, Privacy, ... for portal + storefront) ──
    Route::prefix('static-pages')->name('static-pages.')->middleware('admin.permission:static_pages.view')->group(function () {
        Route::get('/', [StaticPageController::class, 'index'])->name('index');
        Route::post('/datatable', [StaticPageController::class, 'datatable'])->name('datatable');
        Route::get('/create', [StaticPageController::class, 'create'])->name('create')->middleware('admin.permission:static_pages.create');
        Route::post('/', [StaticPageController::class, 'store'])->name('store')->middleware('admin.permission:static_pages.create');
        Route::get('/{staticPage:id}/edit', [StaticPageController::class, 'edit'])->name('edit')->middleware('admin.permission:static_pages.edit');
        Route::put('/{staticPage:id}', [StaticPageController::class, 'update'])->name('update')->middleware('admin.permission:static_pages.edit');
        Route::delete('/{staticPage:id}', [StaticPageController::class, 'destroy'])->name('destroy')->middleware('admin.permission:static_pages.delete');
        Route::post('/{staticPage:id}/toggle', [StaticPageController::class, 'toggleActive'])->name('toggle')->middleware('admin.permission:static_pages.edit');
    });

    // ─── Activity Log ─────────────────────────────────────────────────────────
    Route::prefix('activity-log')->name('activity-log.')->middleware('admin.permission:activity-log.view')->group(function () {
        Route::post('/datatable', [ActivityLogController::class, 'datatable'])->name('datatable');
        Route::get('/causer-search', [ActivityLogController::class, 'causerSearch'])->name('causer-search');
        Route::get('/', [ActivityLogController::class, 'index'])->name('index');
        Route::get('/{id}', [ActivityLogController::class, 'show'])->name('show');
    });

    // ─── Shipping Zones ───────────────────────────────────────────────────────
    Route::prefix('shipping-zones')->name('shipping-zones.')->middleware('admin.permission:settings.view')->group(function () {
        // Zone index + datatable
        Route::get('/', [ShippingZoneController::class, 'index'])->name('index');
        Route::post('/datatable', [ShippingZoneController::class, 'datatable'])->name('datatable');

        // Rates endpoints (specific routes BEFORE /{zone} wildcard)
        Route::post('/rates/datatable', [ShippingZoneController::class, 'getRates'])->name('rates.datatable');
        Route::post('/rates/estimate', [ShippingZoneController::class, 'calculateEstimate'])->name('rates.estimate');
        Route::middleware('admin.permission:settings.edit')->group(function () {
            Route::post('/rates/bulk', [ShippingZoneController::class, 'bulkRates'])->name('rates.bulk');
            Route::post('/rates/copy', [ShippingZoneController::class, 'copyRates'])->name('rates.copy');
            Route::post('/rates', [ShippingZoneController::class, 'storeRate'])->name('rates.store');
            Route::put('/rates/{rate}', [ShippingZoneController::class, 'updateRate'])->name('rates.update');
            Route::delete('/rates/{rate}', [ShippingZoneController::class, 'destroyRate'])->name('rates.destroy');
            Route::post('/rates/{rate}/toggle', [ShippingZoneController::class, 'toggleRate'])->name('rates.toggle');
        });

        // City endpoints (specific before /{zone} wildcard)
        Route::get('/cities/unassigned', [ShippingZoneController::class, 'getUnassigned'])->name('cities.unassigned');
        Route::post('/cities/unassign', [ShippingZoneController::class, 'unassignCity'])->name('cities.unassign')
            ->middleware('admin.permission:settings.edit');

        // Zone show
        Route::get('/{zone}', [ShippingZoneController::class, 'show'])->name('show');

        // Zone CRUD (write operations)
        Route::middleware('admin.permission:settings.edit')->group(function () {
            Route::post('/', [ShippingZoneController::class, 'store'])->name('store');
            Route::put('/{zone}', [ShippingZoneController::class, 'update'])->name('update');
            Route::delete('/{zone}', [ShippingZoneController::class, 'destroy'])->name('destroy');
            Route::post('/{zone}/toggle', [ShippingZoneController::class, 'toggleActive'])->name('toggle');
            Route::post('/{zone}/duplicate', [ShippingZoneController::class, 'duplicate'])->name('duplicate');
        });

        // Distance-based delivery per zone + method (client item #19)
        Route::get('/{zone}/distance-pricing', [ShippingDistancePricingController::class, 'index'])->name('distance-pricing.index');
        Route::middleware('admin.permission:settings.edit')->group(function () {
            Route::put('/{zone}/distance-pricing/{method}', [ShippingDistancePricingController::class, 'update'])->name('distance-pricing.update');
            Route::delete('/{zone}/distance-pricing/{method}', [ShippingDistancePricingController::class, 'destroy'])->name('distance-pricing.destroy');
        });

        // City assignment per zone
        Route::get('/{zone}/cities', [ShippingZoneController::class, 'getCities'])->name('cities');
        Route::post('/{zone}/cities', [ShippingZoneController::class, 'assignCities'])->name('cities.assign')
            ->middleware('admin.permission:settings.edit');
    });

    // ─── Platform Shipping Subsidies ───────────────────────────────────────────
    Route::prefix('shipping-subsidies')->name('shipping-subsidies.')->middleware('admin.permission:settings.view')->group(function () {
        Route::get('/', [ShippingSubsidyController::class, 'index'])->name('index');

        Route::middleware('admin.permission:settings.edit')->group(function () {
            Route::post('/', [ShippingSubsidyController::class, 'store'])->name('store');
            Route::put('/{subsidy}', [ShippingSubsidyController::class, 'update'])->name('update');
            Route::delete('/{subsidy}', [ShippingSubsidyController::class, 'destroy'])->name('destroy');
        });

        Route::get('/vendor-alerts', [ShippingSubsidyController::class, 'vendorAlerts'])->name('alerts.index');
        Route::middleware('admin.permission:settings.edit')->group(function () {
            Route::post('/vendor-alerts/{alert}/accept', [ShippingSubsidyController::class, 'acceptAlert'])->name('alerts.accept');
            Route::post('/vendor-alerts/{alert}/reject', [ShippingSubsidyController::class, 'rejectAlert'])->name('alerts.reject');
        });
    });

    // ─── International Shipping Rates ──────────────────────────────────────────
    // docs/plans/international_product_shipping.md Phase 5.
    Route::prefix('international-shipping-rates')->name('international-shipping-rates.')
        ->middleware('admin.permission:settings.view')
        ->group(function () {
            Route::get('/', [InternationalShippingRateController::class, 'index'])->name('index');
            Route::get('/create', [InternationalShippingRateController::class, 'create'])
                ->middleware('admin.permission:settings.edit')->name('create');
            Route::post('/', [InternationalShippingRateController::class, 'store'])
                ->middleware('admin.permission:settings.edit')->name('store');
            Route::get('/{internationalShippingRate}/edit', [InternationalShippingRateController::class, 'edit'])
                ->middleware('admin.permission:settings.edit')->name('edit');
            Route::put('/{internationalShippingRate}', [InternationalShippingRateController::class, 'update'])
                ->middleware('admin.permission:settings.edit')->name('update');
            Route::delete('/{internationalShippingRate}', [InternationalShippingRateController::class, 'destroy'])
                ->middleware('admin.permission:settings.edit')->name('destroy');
        });

    // ─── Currency Exchange Rates (append-only) ─────────────────────────────────
    // docs/plans/international_product_shipping.md Phase 5. Insert-only UI —
    // no edit/destroy routes, matching currency_exchange_rates' append-only design.
    Route::prefix('currency-exchange-rates')->name('currency-exchange-rates.')
        ->middleware('admin.permission:settings.view')
        ->group(function () {
            Route::get('/', [CurrencyExchangeRateController::class, 'index'])->name('index');
            Route::post('/', [CurrencyExchangeRateController::class, 'store'])
                ->middleware('admin.permission:settings.edit')->name('store');
        });

    // ─── Warehouses ───────────────────────────────────────────────────────────
    Route::prefix('warehouses')->name('warehouses.')->middleware('admin.permission:warehouses.view')->group(function () {
        // Index + datatable
        Route::get('/', [WarehouseController::class, 'index'])->name('index');
        Route::post('/datatable', [WarehouseController::class, 'datatable'])->name('datatable');

        // Create / Store
        Route::get('/create', [WarehouseController::class, 'create'])->name('create');
        Route::post('/', [WarehouseController::class, 'store'])->name('store')->middleware('admin.permission:warehouses.manage');
        Route::delete('/{warehouse}', [WarehouseController::class, 'destroy'])->name('destroy')->middleware('admin.permission:warehouses.manage'); // M2-25

        // Shipping surcharges (must be before /{warehouse} so 'shipping-surcharges' is not treated as a UUID)
        // Applies to FBN-fulfilled listings shipped from a warehouse.
        Route::prefix('shipping-surcharges')->name('shipping-surcharges.')
            ->controller(WarehouseShippingSurchargeController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store')->middleware('admin.permission:warehouses.manage');
                Route::put('/{surcharge}', 'update')->name('update')->middleware('admin.permission:warehouses.manage');
                Route::post('/{surcharge}/toggle-active', 'toggleActive')->name('toggle-active')->middleware('admin.permission:warehouses.manage');
            });

        // Transfers (must be before /{warehouse} so 'transfers' is not treated as a UUID)
        Route::prefix('transfers')->name('transfers.')->group(function () {
            Route::get('/', [WarehouseController::class, 'transfersIndex'])->name('index');
            Route::post('/datatable', [WarehouseController::class, 'transfersDatatable'])->name('datatable');
            Route::get('/create', [WarehouseController::class, 'transferCreate'])->name('create');
            Route::post('/', [WarehouseController::class, 'transferStore'])->name('store')->middleware('admin.permission:warehouses.manage');
            Route::get('/{transfer}', [WarehouseController::class, 'transferShow'])->name('show');
            Route::post('/{transfer}/ship', [WarehouseController::class, 'transferShip'])->name('ship')->middleware('admin.permission:warehouses.manage');
            Route::post('/{transfer}/receive', [WarehouseController::class, 'transferReceive'])->name('receive')->middleware('admin.permission:warehouses.manage');
            Route::post('/{transfer}/cancel', [WarehouseController::class, 'transferCancel'])->name('cancel')->middleware('admin.permission:warehouses.manage');
        });

        // Single warehouse
        Route::get('/{warehouse}', [WarehouseController::class, 'show'])->name('show');
        Route::get('/{warehouse}/edit', [WarehouseController::class, 'edit'])->name('edit');
        Route::put('/{warehouse}', [WarehouseController::class, 'update'])->name('update')->middleware('admin.permission:warehouses.manage');
        Route::post('/{warehouse}/toggle-active', [WarehouseController::class, 'toggleActive'])->name('toggle-active')->middleware('admin.permission:warehouses.manage');
        Route::post('/{warehouse}/exceptional-zones/{zone}/toggle', [WarehouseController::class, 'toggleExceptionalZone'])->name('exceptional-zones.toggle')->middleware('admin.permission:warehouses.manage');

        // Inventory endpoints
        Route::post('/{warehouse}/inventory/datatable', [WarehouseController::class, 'inventoryDatatable'])->name('inventory.datatable');
        Route::post('/{warehouse}/inventory/{inventory}/adjust', [WarehouseController::class, 'adjustInventory'])->name('inventory.adjust')->middleware('admin.permission:warehouses.manage');
        Route::get('/{warehouse}/inventory/{inventory}/movements', [WarehouseController::class, 'movements'])->name('inventory.movements');

        // Daily overage fees report (platform FBN warehouses)
        Route::post('/{warehouse}/overage-fees/datatable', [WarehouseController::class, 'overageFeesDatatable'])->name('overage-fees.datatable');

        // Vendor storage limits (platform FBN warehouses only)
        Route::post('/{warehouse}/vendor-limits', [WarehouseController::class, 'storeVendorLimit'])->name('vendor-limits.store')->middleware('admin.permission:warehouses.manage');
        Route::delete('/{warehouse}/vendor-limits/{limit}', [WarehouseController::class, 'destroyVendorLimit'])->name('vendor-limits.destroy')->middleware('admin.permission:warehouses.manage');
        Route::post('/{warehouse}/vendor-limits/apply-default', [WarehouseController::class, 'applyDefaultLimitToAllVendors'])->name('vendor-limits.apply-default')->middleware('admin.permission:warehouses.manage');
    });

    // ─── Analytics ───────────────────────────────────────────────────────────────
    // ─── Financial Reports ────────────────────────────────────────────────────
    Route::prefix('reports/financial')->name('reports.financial.')->middleware('admin.permission:analytics.view')->group(function () {
        Route::get('/', [FinancialReportController::class, 'index'])->name('index');
        Route::get('/data', [FinancialReportController::class, 'data'])->name('data');
        Route::get('/export', [FinancialReportController::class, 'export'])->name('export');
    });

    // ─── System Tools (P-24: inventory reconcile report, buy-box rebuild trigger) ─
    Route::prefix('system-tools')->name('system-tools.')->middleware('admin.permission:analytics.view')->group(function () {
        Route::post('/inventory-reconcile', [SystemToolsController::class, 'inventoryReconcile'])->name('inventory-reconcile')->middleware('admin.permission:settings.edit');
        Route::post('/buybox-rebuild', [SystemToolsController::class, 'buyboxRebuild'])->name('buybox-rebuild')->middleware('admin.permission:settings.edit');
    });

    // Portal visitor analytics + registration funnel (tracked by the portal, see TrackPortalVisit)
    Route::prefix('portal-analytics')->name('portal-analytics.')->middleware('admin.permission:portal_analytics.view')->group(function () {
        Route::get('/', [PortalAnalyticsController::class, 'index'])->name('index');
        Route::get('/data', [PortalAnalyticsController::class, 'data'])->name('data');
    });

    Route::prefix('analytics')->name('analytics.')->middleware('admin.permission:analytics.view')->group(function () {
        Route::get('/', [AnalyticsController::class, 'index'])->name('index');
        Route::get('/overview', [AnalyticsController::class, 'overview'])->name('overview');
        Route::get('/revenue-chart', [AnalyticsController::class, 'revenueChart'])->name('revenue-chart');
        Route::get('/orders-by-status', [AnalyticsController::class, 'ordersByStatus'])->name('orders-by-status');
        Route::get('/orders-by-payment', [AnalyticsController::class, 'ordersByPaymentMethod'])->name('orders-by-payment');
        Route::get('/top-products', [AnalyticsController::class, 'topProducts'])->name('top-products');
        Route::get('/top-vendors', [AnalyticsController::class, 'topVendors'])->name('top-vendors');
        Route::get('/top-categories', [AnalyticsController::class, 'topCategories'])->name('top-categories');
        Route::get('/customers', [AnalyticsController::class, 'customerStats'])->name('customers');
        Route::get('/search', [AnalyticsController::class, 'searchAnalytics'])->name('search');
        Route::get('/products', [AnalyticsController::class, 'productAnalytics'])->name('products');
        Route::get('/sla', [AnalyticsController::class, 'slaMetrics'])->name('sla');
        Route::get('/ads', [AnalyticsController::class, 'adPerformance'])->name('ads');
        Route::get('/flash-sales', [AnalyticsController::class, 'flashSaleAnalytics'])->name('flash-sales');
        Route::get('/returns', [AnalyticsController::class, 'returnAnalytics'])->name('returns');
        Route::get('/support', [AnalyticsController::class, 'supportMetrics'])->name('support');
    });

    // ─── Payment Gateways (DB-credential Strategy Pattern) ───────────────────
    Route::prefix('payment-gateways')
        ->name('payment-gateways.')
        ->middleware('admin.permission:settings.view')
        ->group(function () {
            Route::get('/', [PaymentGatewayController::class, 'index'])->name('index');
            // Client item 7: allow / block gateways per sub-type (Nawy Options / Global / vendor / marketer) and category.
            Route::get('/rules', [PaymentGatewayRuleController::class, 'index'])->name('rules.index');
            Route::post('/rules', [PaymentGatewayRuleController::class, 'store'])->name('rules.store')->middleware('admin.permission:settings.edit');
            Route::delete('/rules/{rule}', [PaymentGatewayRuleController::class, 'destroy'])->name('rules.destroy')->middleware('admin.permission:settings.edit');
            Route::post('/provider-credentials', [PaymentGatewayController::class, 'saveProviderCredentials'])->name('provider-credentials')->middleware('admin.permission:settings.edit');
            Route::post('/', [PaymentGatewayController::class, 'store'])->name('store')->middleware('admin.permission:settings.edit');
            Route::put('/{countryGateway}', [PaymentGatewayController::class, 'update'])->name('update')->middleware('admin.permission:settings.edit');
            Route::delete('/{countryGateway}', [PaymentGatewayController::class, 'destroy'])->name('destroy')->middleware('admin.permission:settings.edit');
            Route::post('/{countryGateway}/toggle', [PaymentGatewayController::class, 'toggleActive'])->name('toggle')->middleware('admin.permission:settings.edit');
            Route::post('/test-connection', [PaymentGatewayController::class, 'testDraftConnection'])->name('test-draft-connection')->middleware('admin.permission:settings.edit');
            Route::post('/{countryGateway}/test-connection', [PaymentGatewayController::class, 'testConnection'])->name('test-connection')->middleware('admin.permission:settings.edit');
            Route::get('/{countryGateway}/webhook-logs', [PaymentGatewayController::class, 'webhookLogs'])->name('webhook-logs');
            Route::post('/sort-order', [PaymentGatewayController::class, 'updateSortOrder'])->name('sort-order')->middleware('admin.permission:settings.edit');
            Route::post('/gateways/{gateway}/image', [PaymentGatewayController::class, 'uploadImage'])->name('gateways.upload-image')->middleware('admin.permission:settings.edit');
            Route::delete('/gateways/{gateway}/image', [PaymentGatewayController::class, 'deleteImage'])->name('gateways.delete-image')->middleware('admin.permission:settings.edit');
        });

    // ─── Vendor Document Types ────────────────────────────────────────────────
    Route::prefix('vendor-document-types')->name('vendor-document-types.')->middleware('admin.permission:settings.view')->group(function () {
        Route::get('/', [VendorDocumentTypeController::class, 'index'])->name('index');
        Route::post('/', [VendorDocumentTypeController::class, 'store'])->name('store')->middleware('admin.permission:settings.edit');
        Route::post('/requirements', [VendorDocumentTypeController::class, 'updateRequirement'])->name('requirements.update')->middleware('admin.permission:settings.edit');
        Route::put('/{type}', [VendorDocumentTypeController::class, 'update'])->name('update')->middleware('admin.permission:settings.edit');
        Route::delete('/{type}', [VendorDocumentTypeController::class, 'destroy'])->name('destroy')->middleware('admin.permission:settings.edit');
        Route::post('/{type}/toggle', [VendorDocumentTypeController::class, 'toggleActive'])->name('toggle')->middleware('admin.permission:settings.edit');
    });

    // ─── Shipping Methods (resource CRUD) ─────────────────────────────────────
    Route::prefix('shipping-methods')->name('shipping-methods.')->middleware('admin.permission:settings.view')->group(function () {
        Route::get('/', [ShippingMethodController::class, 'index'])->name('index');
        Route::get('/create', [ShippingMethodController::class, 'create'])->name('create')->middleware('admin.permission:settings.edit');
        Route::post('/', [ShippingMethodController::class, 'store'])->name('store')->middleware('admin.permission:settings.edit');
        Route::get('/{shipping_method}/edit', [ShippingMethodController::class, 'edit'])->name('edit')->middleware('admin.permission:settings.edit');
        Route::put('/{shipping_method}', [ShippingMethodController::class, 'update'])->name('update')->middleware('admin.permission:settings.edit');
        Route::delete('/{shipping_method}', [ShippingMethodController::class, 'destroy'])->name('destroy')->middleware('admin.permission:settings.edit');
        Route::post('/{shipping_method}/upload-badge-image', [ShippingMethodController::class, 'uploadBadgeImage'])->name('upload-badge-image')->middleware('admin.permission:settings.edit');
        Route::delete('/{shipping_method}/delete-badge-image', [ShippingMethodController::class, 'deleteBadgeImage'])->name('delete-badge-image')->middleware('admin.permission:settings.edit');
    });

    // ─── Shipping Settings: Carriers / Rates / Country Settings ───────────────
    Route::prefix('shipping-settings')->name('shipping-settings.')->middleware('admin.permission:settings.view')->group(function () {
        Route::get('/', [ShippingSettingController::class, 'index'])->name('index');

        Route::post('/carrier-credentials', [ShippingSettingController::class, 'saveCarrierCredentials'])->name('carrier-credentials')->middleware('admin.permission:settings.edit');

        // Carriers — test MUST come before {carrier} wildcard
        Route::post('/carriers/test', [ShippingSettingController::class, 'testCarrier'])->name('carriers.test')->middleware('admin.permission:settings.edit');
        Route::post('/carriers', [ShippingSettingController::class, 'storeCarrier'])->name('carriers.store')->middleware('admin.permission:settings.edit');
        Route::put('/carriers/{carrier}', [ShippingSettingController::class, 'updateCarrier'])->name('carriers.update')->middleware('admin.permission:settings.edit');
        Route::post('/carriers/{carrier}/toggle', [ShippingSettingController::class, 'toggleCarrier'])->name('carriers.toggle')->middleware('admin.permission:settings.edit');

        // Rates — datatable + store MUST come before {rate} wildcard
        Route::post('/rates/datatable', [ShippingSettingController::class, 'ratesDatatable'])->name('rates.datatable');
        Route::post('/rates', [ShippingSettingController::class, 'storeRate'])->name('rates.store')->middleware('admin.permission:settings.edit');
        Route::put('/rates/{rate}', [ShippingSettingController::class, 'updateRate'])->name('rates.update')->middleware('admin.permission:settings.edit');
        Route::delete('/rates/{rate}', [ShippingSettingController::class, 'destroyRate'])->name('rates.destroy')->middleware('admin.permission:settings.edit');
        Route::post('/rates/{rate}/toggle', [ShippingSettingController::class, 'toggleRate'])->name('rates.toggle')->middleware('admin.permission:settings.edit');

        // Country Settings
        Route::post('/country-settings', [ShippingSettingController::class, 'upsertCountrySetting'])->name('country-settings.upsert')->middleware('admin.permission:settings.edit');
        Route::get('/country-settings', [ShippingSettingController::class, 'countrySettings'])->name('country-settings.index');
    });

    // ─── Shipping Weight Slabs ────────────────────────────────────────────────
    Route::prefix('shipping')->name('shipping.')->middleware('admin.permission:settings.view')->group(function () {
        Route::get('/weight-slabs', [ShippingWeightSlabController::class, 'index'])->name('weight-slabs.index');
        Route::post('/weight-slabs/datatable', [ShippingWeightSlabController::class, 'datatable'])->name('weight-slabs.datatable');
        Route::post('/weight-slabs', [ShippingWeightSlabController::class, 'store'])->name('weight-slabs.store')->middleware('admin.permission:settings.edit');
        Route::put('/weight-slabs/{slab}', [ShippingWeightSlabController::class, 'update'])->name('weight-slabs.update')->middleware('admin.permission:settings.edit');
        Route::delete('/weight-slabs/{slab}', [ShippingWeightSlabController::class, 'destroy'])->name('weight-slabs.destroy')->middleware('admin.permission:settings.edit');
    });

    // ─── Delivery ────────────────────────────────────────────────────────────
    Route::prefix('delivery')->name('delivery.')->middleware('admin.permission:delivery.view')->group(function () {
        // Agents
        Route::get('/agents', [DeliveryAgentController::class, 'index'])->name('agents.index');
        Route::post('/agents', [DeliveryAgentController::class, 'store'])->name('agents.store')->middleware('admin.permission:delivery.manage');
        Route::post('/agents/datatable', [DeliveryAgentController::class, 'datatable'])->name('agents.datatable');
        Route::get('/agents/{agent}', [DeliveryAgentController::class, 'show'])->name('agents.show');
        Route::put('/agents/{agent}', [DeliveryAgentController::class, 'update'])->name('agents.update')->middleware('admin.permission:delivery.manage');
        Route::delete('/agents/{agent}', [DeliveryAgentController::class, 'destroy'])->name('agents.destroy')->middleware('admin.permission:delivery.manage');
        Route::post('/agents/{agent}/suspend', [DeliveryAgentController::class, 'suspend'])->name('agents.suspend')->middleware('admin.permission:delivery.manage');
        Route::post('/agents/{agent}/activate', [DeliveryAgentController::class, 'activate'])->name('agents.activate')->middleware('admin.permission:delivery.manage');
        Route::post('/agents/{agent}/reset-password', [DeliveryAgentController::class, 'resetPassword'])->name('agents.reset-password')->middleware('admin.permission:delivery.manage');
        Route::post('/agents/{agent}/assign-zone', [DeliveryAgentController::class, 'assignToZone'])->name('agents.assign-zone')->middleware('admin.permission:delivery.manage');
        Route::post('/agents/{agent}/assignments/datatable', [DeliveryAgentController::class, 'assignmentsDatatable'])->name('agents.assignments.datatable');
        Route::get('/agents/{agent}/earnings-summary', [DeliveryAgentController::class, 'earningsSummary'])->name('agents.earnings-summary');
        // Documents
        Route::post('/documents/{doc}/verify', [DeliveryAgentController::class, 'verifyDocument'])->name('documents.verify')->middleware('admin.permission:delivery.manage');
        Route::post('/documents/{doc}/reject', [DeliveryAgentController::class, 'rejectDocument'])->name('documents.reject')->middleware('admin.permission:delivery.manage');
        // Zones
        Route::get('/zones', [DeliveryZoneController::class, 'index'])->name('zones.index');
        Route::post('/zones', [DeliveryZoneController::class, 'store'])->name('zones.store')->middleware('admin.permission:delivery.manage');
        Route::get('/zones/live-map', [DeliveryZoneController::class, 'getAgentMap'])->name('zones.live-map');
        Route::get('/zones/{zone}', [DeliveryZoneController::class, 'show'])->name('zones.show');
        Route::put('/zones/{zone}', [DeliveryZoneController::class, 'update'])->name('zones.update')->middleware('admin.permission:delivery.manage');
        Route::delete('/zones/{zone}', [DeliveryZoneController::class, 'destroy'])->name('zones.destroy')->middleware('admin.permission:delivery.manage');
        Route::post('/zones/{zone}/assign-agents', [DeliveryZoneController::class, 'assignAgents'])->name('zones.assign-agents')->middleware('admin.permission:delivery.manage');
        Route::get('/zones/{zone}/agent-map', [DeliveryZoneController::class, 'getAgentMap'])->name('zones.agent-map');
        // Assignments
        Route::get('/assignments', [DeliveryAssignmentController::class, 'index'])->name('assignments.index');
        Route::post('/assignments/datatable', [DeliveryAssignmentController::class, 'datatable'])->name('assignments.datatable');
        Route::post('/assignments/auto-assign', [DeliveryAssignmentController::class, 'autoAssign'])->name('assignments.auto-assign')->middleware('admin.permission:delivery.manage');
        Route::post('/assignments/manual-assign', [DeliveryAssignmentController::class, 'manualAssign'])->name('assignments.manual-assign')->middleware('admin.permission:delivery.manage');
        Route::get('/assignments/live-map', [DeliveryAssignmentController::class, 'liveMap'])->name('assignments.live-map');
        Route::get('/assignments/search/sub-orders', [DeliveryAssignmentController::class, 'searchSubOrders'])->name('assignments.search.sub-orders');
        Route::get('/assignments/search/shipments', [DeliveryAssignmentController::class, 'searchShipments'])->name('assignments.search.shipments');
        // Payouts
        Route::get('/payouts', [DeliveryPayoutController::class, 'index'])->name('payouts.index');
        Route::post('/payouts/datatable', [DeliveryPayoutController::class, 'datatable'])->name('payouts.datatable');
        Route::post('/payouts/generate', [DeliveryPayoutController::class, 'generate'])->name('payouts.generate')->middleware('admin.permission:payouts.approve');
        Route::post('/payouts/{payout}/approve', [DeliveryPayoutController::class, 'approve'])->name('payouts.approve')->middleware('admin.permission:payouts.approve');
        Route::post('/payouts/{payout}/process', [DeliveryPayoutController::class, 'process'])->name('payouts.process')->middleware('admin.permission:payouts.approve');
        // COD Settlements
        Route::prefix('cod-settlements')->name('cod-settlements.')->group(function () {
            Route::get('/', [CodSettlementController::class, 'index'])->name('index');
            Route::post('/generate', [CodSettlementController::class, 'generate'])->name('generate')->middleware('admin.permission:payouts.approve');
            Route::get('/{settlement}', [CodSettlementController::class, 'show'])->name('show');
            Route::post('/{settlement}/settle', [CodSettlementController::class, 'markSettled'])->name('settle')->middleware('admin.permission:payouts.approve');
            Route::post('/{settlement}/dispute', [CodSettlementController::class, 'dispute'])->name('dispute')->middleware('admin.permission:payouts.approve');
        });
    });

    // ── FBN / Fulfillment ─────────────────────────────────────────────────────
    Route::prefix('fbn')->name('fbn.')->group(function () {

        // Inbound requests
        Route::prefix('inbound')->name('inbound.')->middleware('admin.permission:fbn.view')->group(function () {
            Route::get('/', [FbnController::class, 'inboundIndex'])->name('index');
            Route::post('/datatable', [FbnController::class, 'inboundDatatable'])->name('datatable');
            Route::post('/{inboundRequest}/approve', [FbnController::class, 'approveInbound'])->name('approve')->middleware('admin.permission:fbn.manage');
            Route::post('/{inboundRequest}/reject', [FbnController::class, 'rejectInbound'])->name('reject')->middleware('admin.permission:fbn.manage');
            Route::post('/{inboundRequest}/tracking', [FbnController::class, 'updateTracking'])->name('tracking')->middleware('admin.permission:fbn.manage');
            Route::post('/{inboundRequest}/receive', [FbnController::class, 'receiveInbound'])->name('receive')->middleware('admin.permission:fbn.manage');
            Route::get('/{inboundRequest}/fee-preview', [FbnController::class, 'inboundFeePreview'])->name('fee-preview')->middleware('admin.permission:fbn.manage');
        });

        // M1-04: inbound processing fee (per-country settings + charged fees)
        Route::prefix('inbound-fees')->name('inbound-fees.')->group(function () {
            Route::get('/', [FbnInboundFeeController::class, 'index'])->name('index')->middleware('admin.permission:fbn_inbound_fees.view');
            Route::get('/settings', [FbnInboundFeeController::class, 'settings'])->name('settings')->middleware('admin.permission:fbn_inbound_fees.view');
            Route::put('/settings/{country}', [FbnInboundFeeController::class, 'updateSettings'])->name('settings.update')->middleware('admin.permission:fbn_inbound_fees.settings');
            Route::post('/{fee}/reverse', [FbnInboundFeeController::class, 'reverse'])->name('reverse')->middleware('admin.permission:fbn_inbound_fees.reverse');
        });

        // FBN removal: vendor withdrawal requests from Nawy warehouses + per-country removal fee
        Route::prefix('removals')->name('removals.')->group(function () {
            Route::get('/', [FbnRemovalController::class, 'index'])->name('index')->middleware('admin.permission:fbn_removals.view');
            Route::get('/settings', [FbnRemovalController::class, 'settings'])->name('settings')->middleware('admin.permission:fbn_removals.view');
            Route::put('/settings/{country}', [FbnRemovalController::class, 'updateSettings'])->name('settings.update')->middleware('admin.permission:fbn_removals.settings');
            Route::post('/{removal}/approve', [FbnRemovalController::class, 'approve'])->name('approve')->middleware('admin.permission:fbn_removals.manage');
            Route::post('/{removal}/reject', [FbnRemovalController::class, 'reject'])->name('reject')->middleware('admin.permission:fbn_removals.manage');
            Route::post('/{removal}/complete', [FbnRemovalController::class, 'complete'])->name('complete')->middleware('admin.permission:fbn_removals.manage');
        });

        // M2-07: FBN minimum mandatory price rules + below-minimum report
        Route::prefix('minimum-prices')->name('minimum-prices.')->middleware('admin.permission:fbn_min_price.view')->group(function () {
            Route::get('/', [FbnMinimumPriceController::class, 'index'])->name('index');
            Route::get('/report', [FbnMinimumPriceController::class, 'report'])->name('report');
            Route::post('/', [FbnMinimumPriceController::class, 'store'])->name('store')->middleware('admin.permission:fbn_min_price.manage');
            Route::put('/{rule}', [FbnMinimumPriceController::class, 'update'])->name('update')->middleware('admin.permission:fbn_min_price.manage');
            Route::delete('/{rule}', [FbnMinimumPriceController::class, 'destroy'])->name('destroy')->middleware('admin.permission:fbn_min_price.manage');
        });

        // Storage fees
        Route::prefix('storage-fees')->name('storage-fees.')->middleware('admin.permission:fbn_storage_fees.view')->group(function () {
            Route::get('/', [FbnController::class, 'storageFeesIndex'])->name('index');
            Route::post('/datatable', [FbnController::class, 'storageFeesDatatable'])->name('datatable');
            Route::post('/generate', [FbnController::class, 'generateMonthlyFees'])->name('generate')->middleware('admin.permission:fbn_storage_fees.manage');
            Route::get('/generation-status', [FbnController::class, 'storageFeesGenerationStatus'])->name('generation-status');
            Route::post('/{fee}/status', [FbnController::class, 'updateStorageFeeStatus'])->name('status')->middleware('admin.permission:fbn_storage_fees.manage');
            Route::post('/{fee}/revert-status', [FbnController::class, 'revertStorageFeeStatus'])
                ->middleware('admin.permission:fbn_storage_fees.revert_status')
                ->name('revert-status');

            // Free-period rules (min/max weight -> free storage days)
            Route::prefix('free-period-rules')->name('free-period-rules.')->group(function () {
                Route::get('/', [FbnController::class, 'freePeriodRulesIndex'])->name('index');
                Route::post('/', [FbnController::class, 'storeFreePeriodRule'])->name('store')->middleware('admin.permission:fbn_storage_fees.manage');
                Route::get('/pending-impact', [FbnController::class, 'freePeriodRulesPendingImpact'])->name('pending-impact');
                Route::post('/recalculate-pending', [FbnController::class, 'recalculatePendingStorageFees'])->name('recalculate-pending')->middleware('admin.permission:fbn_storage_fees.manage');
                Route::put('/{freePeriodRule}', [FbnController::class, 'updateFreePeriodRule'])->name('update')->middleware('admin.permission:fbn_storage_fees.manage');
                Route::delete('/{freePeriodRule}', [FbnController::class, 'destroyFreePeriodRule'])->name('destroy')->middleware('admin.permission:fbn_storage_fees.manage');
            });
        });

        // Marketplace shipping rules
        Route::prefix('marketplace')->name('marketplace.')->middleware('admin.permission:fbn.view')->group(function () {
            Route::get('/', [FbnController::class, 'marketplaceIndex'])->name('index');
            Route::post('/datatable', [FbnController::class, 'marketplaceDatatable'])->name('datatable');
            Route::post('/', [FbnController::class, 'storeMarketplaceRule'])->name('store')->middleware('admin.permission:fbn.manage');
            Route::put('/{rule}', [FbnController::class, 'updateMarketplaceRule'])->name('update')->middleware('admin.permission:fbn.manage');
            Route::delete('/{rule}', [FbnController::class, 'destroyMarketplaceRule'])->name('destroy')->middleware('admin.permission:fbn.manage');
        });
    });

    // ── M2-25: Trash bin (restorable deleted items) ──────────────────────────────
    Route::prefix('trash')->name('trash.')->middleware('admin.permission:trash.view')->group(function () {
        Route::get('/', [TrashController::class, 'index'])->name('index');
        Route::put('/settings', [TrashController::class, 'updateSettings'])->name('settings')->middleware('admin.permission:trash.settings');
        Route::get('/{entry}', [TrashController::class, 'show'])->name('show');
        Route::post('/{entry}/restore', [TrashController::class, 'restore'])->name('restore')->middleware('admin.permission:trash.restore');
        Route::delete('/{entry}', [TrashController::class, 'purge'])->name('purge')->middleware('admin.permission:trash.purge');
    });

    // ── Vendor Subscriptions ──────────────────────────────────────────────────────
    Route::prefix('subscriptions')->name('subscriptions.')->middleware('admin.permission:subscriptions.view')->group(function () {
        // Plans CRUD
        Route::get('/plans', [SubscriptionController::class, 'plansIndex'])->name('plans.index');
        Route::post('/plans', [SubscriptionController::class, 'storePlan'])->name('plans.store')->middleware('admin.permission:subscriptions.manage');
        Route::put('/plans/{plan}', [SubscriptionController::class, 'updatePlan'])->name('plans.update')->middleware('admin.permission:subscriptions.manage');
        Route::post('/plans/{plan}/toggle-active', [SubscriptionController::class, 'togglePlanActive'])->name('plans.toggle-active')->middleware('admin.permission:subscriptions.manage');
        Route::delete('/plans/{plan}', [SubscriptionController::class, 'destroyPlan'])->name('plans.destroy')->middleware('admin.permission:subscriptions.manage');

        // Vendor subscriptions
        Route::get('/', [SubscriptionController::class, 'index'])->name('index');
        Route::post('/datatable', [SubscriptionController::class, 'datatable'])->name('datatable');
        Route::post('/subscribe-vendor', [SubscriptionController::class, 'subscribeVendor'])->name('subscribe-vendor')->middleware('admin.permission:subscriptions.manage');
        // Specific before wildcard
        Route::get('/invoices/list', [SubscriptionController::class, 'invoicesIndex'])->name('invoices.index');
        Route::post('/invoices/datatable', [SubscriptionController::class, 'invoicesDatatable'])->name('invoices.datatable');
        Route::post('/invoices/{invoice}/mark-paid', [SubscriptionController::class, 'markInvoicePaid'])->name('invoices.mark-paid')->middleware('admin.permission:subscriptions.manage');

        Route::get('/{subscription}', [SubscriptionController::class, 'show'])->name('show');
        Route::post('/{subscription}/cancel', [SubscriptionController::class, 'cancelSubscription'])->name('cancel')->middleware('admin.permission:subscriptions.manage');
    });
    // ─── Classifieds ──────────────────────────────────────────────────────────
    // ─── Contracts: vendor agreements for classified and product categories ───
    Route::get('classifieds/contract-templates', fn () => redirect()->route('admin.contracts.templates.index'))->middleware('admin.permission:contracts.view');

    Route::prefix('contracts')->name('contracts.')->group(function () {
        Route::prefix('templates')->name('templates.')->middleware('admin.permission:contracts.view')->group(function () {
            Route::get('/', [ContractTemplateController::class, 'index'])->name('index');
            Route::get('/create', [ContractTemplateController::class, 'create'])->name('create')->middleware('admin.permission:contracts.manage');
            Route::post('/', [ContractTemplateController::class, 'store'])->name('store')->middleware('admin.permission:contracts.manage');
            Route::get('/{contractTemplate}/edit', [ContractTemplateController::class, 'edit'])->name('edit')->middleware('admin.permission:contracts.manage');
            Route::put('/{contractTemplate}', [ContractTemplateController::class, 'update'])->name('update')->middleware('admin.permission:contracts.manage');
            Route::post('/{contractTemplate}/publish', [ContractTemplateController::class, 'publish'])->name('publish')->middleware('admin.permission:contracts.manage');
            Route::post('/{contractTemplate}/retire', [ContractTemplateController::class, 'retire'])->name('retire')->middleware('admin.permission:contracts.manage');
            Route::post('/{contractTemplate}/reactivate', [ContractTemplateController::class, 'reactivate'])->name('reactivate')->middleware('admin.permission:contracts.manage');
            Route::post('/{contractTemplate}/default', [ContractTemplateController::class, 'setDefault'])->name('default')->middleware('admin.permission:contracts.manage');
            Route::delete('/{contractTemplate}', [ContractTemplateController::class, 'destroy'])->name('destroy')->middleware('admin.permission:contracts.manage');
            Route::get('/marketer-search', [ContractTemplateController::class, 'marketerSearch'])->name('marketer-search');
            Route::get('/{contractTemplate}/signatures', [ContractTemplateController::class, 'signatures'])->name('signatures');
            Route::get('/{contractTemplate}/file/{language}', [ContractTemplateController::class, 'file'])->whereIn('language', ['ar', 'en'])->name('file');
        });

        // Signed customer purchase contracts (customers buying / renting classified items)
        Route::prefix('customer')->name('customer.')->middleware('admin.permission:contracts.view')->group(function () {
            Route::get('/', [CustomerContractController::class, 'index'])->name('index');
            Route::get('/{customerContract}', [CustomerContractController::class, 'show'])->name('show');
            Route::get('/{customerContract}/file', [CustomerContractController::class, 'file'])->name('file');
        });

        Route::get('/signatures', [ContractSignatureController::class, 'index'])
            ->name('signatures.index')
            ->middleware('admin.permission:vendors.view');
        Route::get('/signatures/{contract}/download', [ContractSignatureController::class, 'download'])
            ->name('signatures.download')
            ->middleware('admin.permission:vendors.view');
    });

    Route::prefix('classifieds')->name('classifieds.')->group(function () {

        // Categories
        Route::prefix('categories')->name('categories.')->group(function () {
            Route::get('/', [ClassifiedCategoryController::class, 'index'])->name('index')->middleware('admin.permission:classifieds.view');
            Route::post('/', [ClassifiedCategoryController::class, 'store'])->name('store')->middleware('admin.permission:categories.create');
            Route::put('/{category}', [ClassifiedCategoryController::class, 'update'])->name('update')->middleware('admin.permission:categories.edit');
            Route::delete('/{category}', [ClassifiedCategoryController::class, 'destroy'])->name('destroy')->middleware('admin.permission:categories.delete');
            Route::post('/{category}/toggle', [ClassifiedCategoryController::class, 'toggleActive'])->name('toggle')->middleware('admin.permission:categories.edit');
            Route::post('/reorder', [ClassifiedCategoryController::class, 'reorder'])->name('reorder')->middleware('admin.permission:categories.edit');
            // WS12 #25: per-category marketer commission settings (marketer_default_commissions, same store as Marketer Settings).
            Route::get('/{category}/commission', [ClassifiedCategoryCommissionController::class, 'edit'])->name('commission.edit')->middleware('admin.permission:classifieds.view');
            Route::put('/{category}/commission', [ClassifiedCategoryCommissionController::class, 'update'])->name('commission.update')->middleware('admin.permission:marketer_fee_settings.edit');
        });

        // Listings (review queue)
        Route::prefix('listings')->name('listings.')->middleware('admin.permission:classifieds.view')->group(function () {
            Route::get('/', [ClassifiedListingController::class, 'index'])->name('index');
            Route::get('/{listing}', [ClassifiedListingController::class, 'show'])->name('show');
            Route::get('/{listing}/edit', [ClassifiedListingController::class, 'edit'])->name('edit')->middleware('admin.permission:classifieds.manage');
            Route::put('/{listing}', [ClassifiedListingController::class, 'update'])->name('update')->middleware('admin.permission:classifieds.manage');
            Route::post('/{listing}/approve', [ClassifiedListingController::class, 'approve'])->name('approve')->middleware('admin.permission:classifieds.manage');
            Route::post('/{listing}/reject', [ClassifiedListingController::class, 'reject'])->name('reject')->middleware('admin.permission:classifieds.manage');
        });

        // Attachment verification
        Route::post('/attachments/{attachment}/verify', [ClassifiedListingController::class, 'verifyAttachment'])
            ->name('attachments.verify')->middleware('admin.permission:classifieds.manage');
    });

    // ─── Admin Listings (Platform Listings) ──────────────────────────────────
    Route::prefix('admin-listings')->name('admin-listings.')
        ->middleware('admin.permission:admin_listings.view')
        ->group(function () {
            Route::get('/', [AdminListingController::class, 'index'])->name('index');
            Route::post('/datatable', [AdminListingController::class, 'datatable'])->name('datatable');
            Route::post('/bulk', [AdminListingController::class, 'bulkAction'])
                ->middleware('admin.permission:admin_listings.edit')->name('bulk');
            Route::get('/create', [AdminListingController::class, 'create'])
                ->middleware('admin.permission:admin_listings.create')->name('create');
            Route::get('/search/variants', [AdminListingController::class, 'searchVariants'])->name('search-variants');
            Route::post('/', [AdminListingController::class, 'store'])
                ->middleware('admin.permission:admin_listings.create')->name('store');
            Route::get('/{adminListing}/edit', [AdminListingController::class, 'edit'])
                ->middleware('admin.permission:admin_listings.edit')->name('edit');
            Route::put('/{adminListing}', [AdminListingController::class, 'update'])
                ->middleware('admin.permission:admin_listings.edit')->name('update');
            Route::delete('/{adminListing}', [AdminListingController::class, 'destroy'])
                ->middleware('admin.permission:admin_listings.delete')->name('destroy');
            Route::post('/{adminListing}/activate', [AdminListingController::class, 'activate'])
                ->middleware('admin.permission:admin_listings.toggle_status')->name('activate');
            Route::post('/{adminListing}/toggle-status', [AdminListingController::class, 'toggleStatus'])
                ->middleware('admin.permission:admin_listings.toggle_status')->name('toggle-status');
            Route::put('/{adminListing}/promo-badges', [AdminListingController::class, 'updatePromoBadges'])
                ->middleware('admin.permission:admin_listings.edit')->name('promo-badges.update');
            Route::post('/{adminListing}/reference', [AdminListingController::class, 'saveReference'])
                ->middleware('admin.permission:admin_listings.edit')->name('save-reference');
            Route::patch('/{adminListing}/status', [AdminListingController::class, 'updateStatus'])
                ->middleware('admin.permission:admin_listings.toggle_status')->name('update-status');
            Route::post('/{adminListing}/adjust-stock', [AdminListingController::class, 'adjustStock'])
                ->middleware('admin.permission:admin_listings.edit')->name('adjust-stock');
            Route::post('/{adminListing}/clear-cache', [AdminListingController::class, 'clearCache'])
                ->middleware('admin.permission:admin_listings.edit')
                ->name('clear-cache');
            Route::post('/{adminListing}/ships-to', [InternationalShippingEligibilityController::class, 'updateForAdminListing'])
                ->middleware('admin.permission:admin_listings.edit')
                ->name('ships-to.update');
            Route::get('/{adminListing}/inventory', [AdminListingInventoryController::class, 'index'])
                ->name('inventory.index');
            Route::post('/{adminListing}/inventory', [AdminListingInventoryController::class, 'store'])
                ->middleware('admin.permission:admin_listings.edit')->name('inventory.store');
            Route::put('/{adminListing}/inventory/{inventory}', [AdminListingInventoryController::class, 'update'])
                ->middleware('admin.permission:admin_listings.edit')->name('inventory.update');
            Route::post('/{adminListing}/shipping-rule', [AdminListingController::class, 'saveShippingRule'])
                ->middleware('admin.permission:admin_listings.edit')->name('save-shipping-rule');
            Route::post('/{adminListing}/cost-references/datatable', [AdminListingController::class, 'costReferences'])
                ->name('cost-references.datatable');
            Route::post('/{adminListing}/cost-references', [AdminListingController::class, 'storeCostReference'])
                ->name('cost-references.store')->middleware('admin.permission:products.cost_data.edit');
            Route::put('/{adminListing}/cost-references/{costReference}', [AdminListingController::class, 'updateCostReference'])
                ->name('cost-references.update')->middleware('admin.permission:products.cost_data.edit');
            Route::delete('/{adminListing}/cost-references/{costReference}', [AdminListingController::class, 'destroyCostReference'])
                ->name('cost-references.destroy')->middleware('admin.permission:products.cost_data.edit');
            Route::get('/{adminListing}/reviews', [AdminListingReviewController::class, 'index'])
                ->name('reviews.index');
            Route::get('/{adminListing}', [AdminListingController::class, 'show'])->name('show');
        });

    // ─── Vendor Listings ──────────────────────────────────────────────────────
    Route::prefix('vendor-listings')->name('vendor-listings.')
        ->middleware('admin.permission:vendors.view')
        ->group(function () {
            Route::get('/', [VendorListingController::class, 'index'])->name('index');
            Route::post('/datatable', [VendorListingController::class, 'datatable'])->name('datatable');
            Route::get('/{vendorListing}/edit', [VendorListingController::class, 'edit'])->name('edit');
            Route::put('/{vendorListing}', [VendorListingController::class, 'update'])->name('update')->middleware('admin.permission:vendors.edit');
            Route::post('/{vendorListing}/clear-cache', [VendorListingController::class, 'clearCache'])
                ->name('clear-cache');
            Route::post('/{vendorListing}/ships-to', [InternationalShippingEligibilityController::class, 'updateForVendorListing'])
                ->name('ships-to.update')->middleware('admin.permission:vendors.edit');
            Route::get('/{vendorListing}', [VendorListingController::class, 'show'])->name('show');
        });

    // ─── Travel Agencies & Packages ───────────────────────────────────────────
    Route::prefix('travel')->name('travel.')->group(function () {

        Route::prefix('agencies')->name('agencies.')->middleware('admin.permission:travel.view')->group(function () {
            Route::get('/', [TravelAgencyController::class, 'index'])->name('index');
            Route::get('/datatable', [TravelAgencyController::class, 'datatable'])->name('datatable');
            Route::get('/{travelAgency}', [TravelAgencyController::class, 'show'])->name('show');
            Route::post('/{travelAgency}/approve', [TravelAgencyController::class, 'approve'])->name('approve')->middleware('admin.permission:travel.approve');
            Route::post('/{travelAgency}/suspend', [TravelAgencyController::class, 'suspend'])->name('suspend')->middleware('admin.permission:travel.suspend');
            Route::post('/{travelAgency}/reactivate', [TravelAgencyController::class, 'reactivate'])->name('reactivate')->middleware('admin.permission:travel.approve');
            Route::post('/{travelAgency}/reject', [TravelAgencyController::class, 'reject'])->name('reject')->middleware('admin.permission:travel.reject');
        });

        Route::prefix('change-requests')->name('change-requests.')
            ->middleware('admin.permission:travel_agency_change_requests.view')
            ->group(function () {
                Route::get('/', [TravelAgencyChangeRequestController::class, 'index'])->name('index');
                Route::get('/{changeRequest}', [TravelAgencyChangeRequestController::class, 'show'])->name('show');
                Route::post('/{changeRequest}/approve', [TravelAgencyChangeRequestController::class, 'approve'])
                    ->name('approve')
                    ->middleware('admin.permission:travel_agency_change_requests.approve');
                Route::post('/{changeRequest}/reject', [TravelAgencyChangeRequestController::class, 'reject'])
                    ->name('reject')
                    ->middleware('admin.permission:travel_agency_change_requests.approve');
            });

        Route::prefix('bookable-units')->name('bookable-units.')->middleware('admin.permission:travel.view')->group(function () {
            Route::get('/', [AdminBookableUnitController::class, 'index'])->name('index');
            Route::get('/{bookableUnit}', [AdminBookableUnitController::class, 'show'])->name('show');
            Route::post('/{bookableUnit}/approve', [AdminBookableUnitController::class, 'approve'])->name('approve')->middleware('admin.permission:travel.approve');
            Route::post('/{bookableUnit}/reject', [AdminBookableUnitController::class, 'reject'])->name('reject')->middleware('admin.permission:travel.reject');
            Route::post('/{bookableUnit}/status', [AdminBookableUnitController::class, 'changeStatus'])->name('status')->middleware('admin.permission:travel.approve');
        });

        Route::prefix('packages')->name('packages.')->middleware('admin.permission:travel.view')->group(function () {
            Route::get('/', [TravelPackageController::class, 'index'])->name('index');
            Route::post('/datatable', [TravelPackageController::class, 'datatable'])->name('datatable');
            Route::get('/{travelPackage}', [TravelPackageController::class, 'show'])->name('show');
            Route::post('/{travelPackage}/approve', [TravelPackageController::class, 'approve'])->name('approve')->middleware('admin.permission:travel.approve');
            Route::post('/{travelPackage}/reject', [TravelPackageController::class, 'reject'])->name('reject')->middleware('admin.permission:travel.reject');
            Route::post('/{travelPackage}/expire', [TravelPackageController::class, 'expire'])->name('expire')->middleware('admin.permission:travel.suspend');
            Route::get('/{travelPackage}/contract', [TravelPackageController::class, 'downloadContract'])->name('contract.download');
            Route::post('/{travelPackage}/categories', [TravelPackageController::class, 'syncCategories'])->name('categories.sync')->middleware('admin.permission:travel.approve');
        });

        Route::prefix('bookings')->name('bookings.')->middleware('admin.permission:travel.view')->group(function () {
            Route::get('/', [TravelBookingController::class, 'index'])->name('index');
            Route::post('/datatable', [TravelBookingController::class, 'datatable'])->name('datatable');
            Route::get('/{travelBooking}', [TravelBookingController::class, 'show'])->name('show');
            Route::get('/{travelBooking}/passport', [TravelBookingController::class, 'downloadPassport'])->name('passport.download');
        });

        Route::prefix('countries')->name('countries.')->group(function () {
            Route::get('/', [TravelCountryController::class, 'index'])->name('index')->middleware('admin.permission:travel.view');
            Route::post('/', [TravelCountryController::class, 'store'])->name('store')->middleware('admin.permission:travel.geography.manage');
            Route::put('/{travelCountry}', [TravelCountryController::class, 'update'])->name('update')->middleware('admin.permission:travel.geography.manage');
            Route::delete('/{travelCountry}', [TravelCountryController::class, 'destroy'])->name('destroy')->middleware('admin.permission:travel.geography.manage');
        });

        Route::prefix('cities')->name('cities.')->group(function () {
            Route::get('/', [TravelCityController::class, 'index'])->name('index')->middleware('admin.permission:travel.view');
            Route::post('/', [TravelCityController::class, 'store'])->name('store')->middleware('admin.permission:travel.geography.manage');
            Route::put('/{travelCity}', [TravelCityController::class, 'update'])->name('update')->middleware('admin.permission:travel.geography.manage');
            Route::delete('/{travelCity}', [TravelCityController::class, 'destroy'])->name('destroy')->middleware('admin.permission:travel.geography.manage');
        });

        Route::prefix('inquiries')->name('inquiries.')->middleware('admin.permission:travel.view')->group(function () {
            Route::get('/', [TravelPackageInquiryController::class, 'index'])->name('index');
            Route::post('/{inquiry}/convert', [TravelPackageInquiryController::class, 'convertToBooking'])->name('convert')->middleware('admin.permission:travel.approve');
        });

        Route::prefix('inclusions')->name('inclusions.')->group(function () {
            Route::get('/', [TravelInclusionController::class, 'index'])->name('index')->middleware('admin.permission:travel.view');
            Route::post('/', [TravelInclusionController::class, 'store'])->name('store')->middleware('admin.permission:travel.geography.manage');
            Route::put('/{travelInclusion}', [TravelInclusionController::class, 'update'])->name('update')->middleware('admin.permission:travel.geography.manage');
            Route::delete('/{travelInclusion}', [TravelInclusionController::class, 'destroy'])->name('destroy')->middleware('admin.permission:travel.geography.manage');
        });

        Route::prefix('categories')->name('categories.')->group(function () {
            Route::get('/', [TravelCategoryController::class, 'index'])->name('index')->middleware('admin.permission:travel.view');
            Route::post('/', [TravelCategoryController::class, 'store'])->name('store')->middleware('admin.permission:travel.geography.manage');
            Route::put('/{travelCategory}', [TravelCategoryController::class, 'update'])->name('update')->middleware('admin.permission:travel.geography.manage');
            Route::delete('/{travelCategory}', [TravelCategoryController::class, 'destroy'])->name('destroy')->middleware('admin.permission:travel.geography.manage');
        });
    });

    // ─── Shipping Companies (Carrier Portal) ─────────────────────────────────
    Route::prefix('shipping-companies')->name('shipping-companies.')->middleware('admin.permission:shipping_companies.view')->group(function () {
        Route::get('/', [ShippingCompanyController::class, 'index'])->name('index');

        Route::get('/create', [ShippingCompanyController::class, 'create'])
            ->name('create')
            ->middleware('admin.permission:settings.edit');

        Route::post('/', [ShippingCompanyController::class, 'store'])
            ->name('store')
            ->middleware('admin.permission:settings.edit');

        Route::get('/fallback-rules', [ShippingCompanyController::class, 'fallbackRules'])->name('fallback-rules.index');
        Route::post('/fallback-rules', [ShippingCompanyController::class, 'storeFallbackRule'])->name('fallback-rules.store')->middleware('admin.permission:settings.edit');
        Route::delete('/fallback-rules/{rule}', [ShippingCompanyController::class, 'destroyFallbackRule'])->name('fallback-rules.destroy')->middleware('admin.permission:settings.edit');

        Route::post('/supervisors/{supervisor}/toggle-notifications', [ShippingCompanyController::class, 'toggleSupervisorNotifications'])->name('supervisors.toggle-notifications')->middleware('admin.permission:settings.edit');

        Route::post('/supervisors', [ShippingCompanyController::class, 'storeSupervisor'])
            ->name('supervisors.store')
            ->middleware('admin.permission:settings.edit');

        Route::put('/supervisors/{supervisor}', [ShippingCompanyController::class, 'updateSupervisor'])
            ->name('supervisors.update')
            ->middleware('admin.permission:settings.edit');

        Route::post('/supervisors/{supervisor}/reset-password', [ShippingCompanyController::class, 'resetSupervisorPassword'])
            ->name('supervisors.reset-password')
            ->middleware('admin.permission:settings.edit');

        Route::delete('/supervisors/{supervisor}', [ShippingCompanyController::class, 'destroySupervisor'])
            ->name('supervisors.destroy')
            ->middleware('admin.permission:settings.edit');

        Route::get('/{shippingCompany}', [ShippingCompanyController::class, 'show'])->name('show');
        Route::put('/{shippingCompany}', [ShippingCompanyController::class, 'update'])
            ->name('update')
            ->middleware('admin.permission:settings.edit');
        Route::delete('/{shippingCompany}', [ShippingCompanyController::class, 'destroy'])
            ->name('destroy')
            ->middleware('admin.permission:settings.edit');
        Route::post('/{shippingCompany}/approve', [ShippingCompanyController::class, 'approve'])->name('approve')->middleware('admin.permission:settings.edit');
        Route::post('/{shippingCompany}/suspend', [ShippingCompanyController::class, 'suspend'])->name('suspend')->middleware('admin.permission:settings.edit');
    });

    // ─── Wallets ──────────────────────────────────────────────────────────────
    Route::prefix('wallets')->name('wallets.')->middleware('admin.permission:wallets.view')->group(function () {
        Route::get('/', [WalletController::class, 'index'])->name('index');
        Route::post('/datatable', [WalletController::class, 'datatable'])->name('datatable');
        Route::get('/{wallet}', [WalletController::class, 'show'])->name('show');
        Route::post('/{wallet}/adjust', [WalletController::class, 'adjustBalance'])->name('adjust')->middleware('admin.permission:wallet.manual_adjust');
        Route::patch('/{wallet}/freeze', [WalletController::class, 'freezeWallet'])->name('freeze')->middleware('admin.permission:wallets.manage');
        Route::patch('/{wallet}/unfreeze', [WalletController::class, 'unfreezeWallet'])->name('unfreeze')->middleware('admin.permission:wallets.manage');

        // Withdrawal requests
        Route::get('/withdrawals/queue', [WalletController::class, 'withdrawalRequests'])->name('withdrawals');
        Route::patch('/withdrawals/{withdrawal}/approve', [WalletController::class, 'approveWithdrawal'])->name('withdrawals.approve')->middleware('admin.permission:wallets.manage');
        Route::patch('/withdrawals/{withdrawal}/reject', [WalletController::class, 'rejectWithdrawal'])->name('withdrawals.reject')->middleware('admin.permission:wallets.manage');
        Route::patch('/withdrawals/{withdrawal}/processed', [WalletController::class, 'markWithdrawalProcessed'])->name('withdrawals.processed')->middleware('admin.permission:wallets.manage');

        // COD settlements
        Route::get('/cod/settlements', [WalletController::class, 'codSettlements'])->name('cod-settlements');
        Route::post('/cod/settlements/run', [WalletController::class, 'runCodSettlement'])->name('cod-settlements.run')->middleware('admin.permission:wallets.manage');
        Route::patch('/cod/settlements/{settlement}/settle', [WalletController::class, 'markSettlementSettled'])->name('cod-settlements.settle')->middleware('admin.permission:wallets.manage');
    });

    // ── AI Features Dashboard ─────────────────────────────────────────────
    // ─── AI assist in forms (M2-09 writing/translation, M2-35 category/price suggestions) ─────
    Route::prefix('ai/assist')->name('ai.assist.')->middleware(['admin.permission:ai.assist'])->group(function () {
        Route::get('/status', [AiAssistController::class, 'status'])->name('status');
        Route::post('/write', [AiAssistController::class, 'write'])->name('write');
        Route::post('/translate', [AiAssistController::class, 'translate'])->name('translate');
        Route::post('/improve', [AiAssistController::class, 'improve'])->name('improve');
        Route::post('/images/review', [AiAssistController::class, 'reviewImages'])->name('images.review');
        Route::post('/images/generate', [AiAssistController::class, 'generateImage'])->name('images.generate');
        Route::post('/categorise', [AiAssistController::class, 'categorise'])->name('categorise');
        Route::post('/pricing', [AiAssistController::class, 'pricing'])->name('pricing');
        Route::post('/suggestions/{suggestion}/resolve', [AiAssistController::class, 'resolve'])->whereUuid('suggestion')->name('resolve');
    });
    Route::match(['get', 'post'], 'ai/insights', [AiAssistController::class, 'insights'])->name('ai.insights')->middleware(['admin.permission:analytics.view', 'throttle:30,60']);

    Route::prefix('ai')->name('ai.')->middleware('admin.permission:ai.view')->group(function () {
        Route::get('/', [AiDashboardController::class, 'index'])->name('index');
        Route::post('/credits/allocate', [AiDashboardController::class, 'allocateCredits'])->name('credits.allocate')->middleware('admin.permission:ai.manage');
        Route::post('/embeddings/backfill', [AiDashboardController::class, 'backfillEmbeddings'])->name('embeddings.backfill')->middleware('admin.permission:ai.manage');
        Route::post('/prices', [AiDashboardController::class, 'updatePrices'])->name('prices.update')->middleware('admin.permission:ai.manage');
        Route::post('/tryon-types', [AiDashboardController::class, 'updateTryonTypes'])->name('tryon-types.update')->middleware('admin.permission:settings.edit');
        Route::post('/storefront-settings', [AiDashboardController::class, 'updateStorefrontSettings'])->name('storefront-settings.update')->middleware('admin.permission:settings.edit');
    });

    // ── Radio ─────────────────────────────────────────────────────────────────
    // ── Live Streams ──────────────────────────────────────────────────────────
    Route::prefix('live-streams')->name('live-streams.')->middleware('admin.permission:live_streams.view')->group(function () {
        Route::get('/', [LiveStreamController::class, 'index'])->name('index');
        Route::get('/create', [LiveStreamController::class, 'create'])->name('create');
        Route::post('/', [LiveStreamController::class, 'store'])->name('store')->middleware('admin.permission:live_streams.manage');
        Route::get('/{liveStream}', [LiveStreamController::class, 'show'])->name('show');
        Route::get('/{liveStream}/edit', [LiveStreamController::class, 'edit'])->name('edit');
        Route::put('/{liveStream}', [LiveStreamController::class, 'update'])->name('update')->middleware('admin.permission:live_streams.manage');
        Route::delete('/{liveStream}', [LiveStreamController::class, 'destroy'])->name('destroy')->middleware('admin.permission:live_streams.manage');
        Route::post('/{liveStream}/go-live', [LiveStreamController::class, 'goLive'])->name('go-live')->middleware('admin.permission:live_streams.manage');
        Route::post('/{liveStream}/end', [LiveStreamController::class, 'endStream'])->name('end')->middleware('admin.permission:live_streams.manage');
        Route::post('/{liveStream}/heartbeat', [LiveStreamController::class, 'heartbeat'])->name('heartbeat')->middleware('admin.permission:live_streams.manage');
        Route::post('/{liveStream}/signal', [LiveStreamController::class, 'signal'])->middleware('throttle:600,1')->name('signal')->middleware('admin.permission:live_streams.manage');
        Route::post('/{liveStream}/media', [LiveStreamController::class, 'media'])->name('media')->middleware('admin.permission:live_streams.manage');
        Route::get('/{liveStream}/comments', [LiveStreamController::class, 'comments'])->name('comments');
        Route::delete('/{liveStream}/comments/{comment}', [LiveStreamController::class, 'deleteComment'])->name('comments.destroy')->middleware('admin.permission:live_streams.manage');
    });

    // ─── Carrier Claims ───────────────────────────────────────────────────────
    Route::prefix('carrier-claims')->name('carrier-claims.')->middleware('admin.permission:carrier-claims.view')->group(function () {
        Route::get('/', [CarrierClaimController::class, 'index'])->name('index');
        Route::get('/{carrierClaim}', [CarrierClaimController::class, 'show'])->name('show');
        Route::patch('/{carrierClaim}/resolve', [CarrierClaimController::class, 'resolve'])->name('resolve')->middleware('admin.permission:carrier-claims.resolve');
        Route::patch('/{carrierClaim}/under-review', [CarrierClaimController::class, 'markUnderReview'])->name('under-review')->middleware('admin.permission:carrier-claims.resolve');
    });

    // ─── Carrier Scorecard ────────────────────────────────────────────────────
    Route::prefix('carrier-scorecard')->name('carrier-scorecard.')->middleware('admin.permission:payouts.view')->group(function () {
        Route::get('/', [CarrierScorecardController::class, 'index'])->name('index');
        Route::get('/{shippingCompany}', [CarrierScorecardController::class, 'show'])->name('show');
        Route::get('/{shippingCompany}/trend', [CarrierScorecardController::class, 'trendData'])->name('trend');
    });

    // ─── Packaging Supplies ───────────────────────────────────────────────────
    Route::prefix('packaging')->name('packaging.')->middleware('admin.permission:packaging.manage')->group(function () {
        Route::get('/catalog', [PackagingSupplyController::class, 'catalog'])->name('catalog');
        Route::post('/catalog/datatable', [PackagingSupplyController::class, 'datatableCatalog'])->name('catalog.datatable');
        Route::post('/catalog', [PackagingSupplyController::class, 'storeCatalogItem'])->name('catalog.store');
        Route::get('/catalog/{supply}', [PackagingSupplyController::class, 'getCatalogItem'])->name('catalog.show');
        Route::put('/catalog/{supply}', [PackagingSupplyController::class, 'updateCatalogItem'])->name('catalog.update');
        Route::delete('/catalog/{supply}', [PackagingSupplyController::class, 'destroyCatalogItem'])->name('catalog.destroy');
        Route::patch('/catalog/{supply}/toggle', [PackagingSupplyController::class, 'toggleActive'])->name('catalog.toggle');

        Route::get('/types', [PackagingSupplyTypeController::class, 'index'])->name('types.index');
        Route::post('/types', [PackagingSupplyTypeController::class, 'store'])->name('types.store');
        Route::put('/types/{packagingSupplyType}', [PackagingSupplyTypeController::class, 'update'])->name('types.update');
        Route::patch('/types/{packagingSupplyType}/toggle', [PackagingSupplyTypeController::class, 'toggle'])->name('types.toggle');
        Route::delete('/types/{packagingSupplyType}', [PackagingSupplyTypeController::class, 'destroy'])->name('types.destroy');

        Route::get('/requests', [PackagingSupplyController::class, 'requests'])->name('requests');
        Route::post('/requests/datatable', [PackagingSupplyController::class, 'datatableRequests'])->name('requests.datatable');
        Route::get('/requests/{request}', [PackagingSupplyController::class, 'showRequest'])->name('requests.show');
        Route::post('/requests/{request}/approve', [PackagingSupplyController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{request}/reject', [PackagingSupplyController::class, 'reject'])->name('requests.reject');
        Route::post('/requests/{request}/ship', [PackagingSupplyController::class, 'markShipped'])->name('requests.ship');
        Route::post('/requests/{request}/deliver', [PackagingSupplyController::class, 'markDelivered'])->name('requests.deliver');
    });

    // ─── Blog Categories ──────────────────────────────────────────────────────
    Route::prefix('blog/categories')->name('blog.categories.')->middleware('admin.permission:blog.view')->group(function () {
        Route::post('/reorder', [BlogCategoryController::class, 'reorder'])->name('reorder')->middleware('admin.permission:blog.manage');
        Route::get('/', [BlogCategoryController::class, 'index'])->name('index');
        Route::post('/', [BlogCategoryController::class, 'store'])->name('store')->middleware('admin.permission:blog.manage');
        Route::put('/{category}', [BlogCategoryController::class, 'update'])->name('update')->middleware('admin.permission:blog.manage');
        Route::delete('/{category}', [BlogCategoryController::class, 'destroy'])->name('destroy')->middleware('admin.permission:blog.manage');
        Route::post('/{category}/toggle', [BlogCategoryController::class, 'toggleActive'])->name('toggle')->middleware('admin.permission:blog.manage');
    });

    // ─── Blog Posts ───────────────────────────────────────────────────────────
    Route::prefix('blog/posts')->name('blog.posts.')->middleware('admin.permission:blog.view')->group(function () {
        Route::post('/datatable', [BlogPostController::class, 'datatable'])->name('datatable');
        Route::get('/create', [BlogPostController::class, 'create'])->name('create');
        Route::get('/', [BlogPostController::class, 'index'])->name('index');
        Route::post('/', [BlogPostController::class, 'store'])->name('store')->middleware('admin.permission:blog.manage');
        Route::get('/{post}/edit', [BlogPostController::class, 'edit'])->name('edit');
        Route::put('/{post}', [BlogPostController::class, 'update'])->name('update')->middleware('admin.permission:blog.manage');
        Route::delete('/{post}', [BlogPostController::class, 'destroy'])->name('destroy')->middleware('admin.permission:blog.manage');
        Route::post('/{post}/archive', [BlogPostController::class, 'archive'])->name('archive')->middleware('admin.permission:blog.manage');
        Route::post('/{post}/feature', [BlogPostController::class, 'feature'])->name('feature')->middleware('admin.permission:blog.manage');
        Route::delete('/{post}/attachments/{file}', [BlogPostController::class, 'deleteAttachment'])->name('attachments.delete')->middleware('admin.permission:blog.manage');
    });

    // ─── Ad Support Collections (Knowledge Hub) ──────────────────────────────
    Route::prefix('adsupport/collections')->name('adsupport.collections.')->middleware('admin.permission:adsupport.view')->group(function () {
        Route::post('/reorder', [AdSupportCollectionController::class, 'reorder'])->name('reorder')->middleware('admin.permission:adsupport.manage');
        Route::get('/', [AdSupportCollectionController::class, 'index'])->name('index');
        Route::post('/', [AdSupportCollectionController::class, 'store'])->name('store')->middleware('admin.permission:adsupport.manage');
        Route::put('/{collection:id}', [AdSupportCollectionController::class, 'update'])->name('update')->middleware('admin.permission:adsupport.manage');
        Route::delete('/{collection:id}', [AdSupportCollectionController::class, 'destroy'])->name('destroy')->middleware('admin.permission:adsupport.manage');
        Route::post('/{collection:id}/toggle', [AdSupportCollectionController::class, 'toggleActive'])->name('toggle')->middleware('admin.permission:adsupport.manage');
    });

    // ─── Ad Support Articles (Knowledge Hub) ─────────────────────────────────
    Route::prefix('adsupport/articles')->name('adsupport.articles.')->middleware('admin.permission:adsupport.view')->group(function () {
        Route::post('/datatable', [AdSupportArticleController::class, 'datatable'])->name('datatable');
        Route::get('/create', [AdSupportArticleController::class, 'create'])->name('create');
        Route::get('/', [AdSupportArticleController::class, 'index'])->name('index');
        Route::post('/', [AdSupportArticleController::class, 'store'])->name('store')->middleware('admin.permission:adsupport.manage');
        Route::get('/{article:id}/edit', [AdSupportArticleController::class, 'edit'])->name('edit');
        Route::put('/{article:id}', [AdSupportArticleController::class, 'update'])->name('update')->middleware('admin.permission:adsupport.manage');
        Route::delete('/{article:id}', [AdSupportArticleController::class, 'destroy'])->name('destroy')->middleware('admin.permission:adsupport.manage');
        Route::post('/{article:id}/feature', [AdSupportArticleController::class, 'feature'])->name('feature')->middleware('admin.permission:adsupport.manage');
    });

    // ─── Help Center Categories (Portal) ─────────────────────────────────────
    Route::prefix('helpcenter/categories')->name('helpcenter.categories.')->middleware('admin.permission:help_center.view')->group(function () {
        Route::post('/reorder', [HelpCenterCategoryController::class, 'reorder'])->name('reorder')->middleware('admin.permission:help_center.manage');
        Route::get('/', [HelpCenterCategoryController::class, 'index'])->name('index');
        Route::post('/', [HelpCenterCategoryController::class, 'store'])->name('store')->middleware('admin.permission:help_center.manage');
        Route::put('/{category:id}', [HelpCenterCategoryController::class, 'update'])->name('update')->middleware('admin.permission:help_center.manage');
        Route::delete('/{category:id}', [HelpCenterCategoryController::class, 'destroy'])->name('destroy')->middleware('admin.permission:help_center.manage');
        Route::post('/{category:id}/toggle', [HelpCenterCategoryController::class, 'toggleActive'])->name('toggle')->middleware('admin.permission:help_center.manage');
    });

    // ─── Help Center Articles (Portal) ───────────────────────────────────────
    Route::prefix('helpcenter/articles')->name('helpcenter.articles.')->middleware('admin.permission:help_center.view')->group(function () {
        Route::post('/datatable', [HelpCenterArticleController::class, 'datatable'])->name('datatable');
        Route::get('/create', [HelpCenterArticleController::class, 'create'])->name('create');
        Route::get('/', [HelpCenterArticleController::class, 'index'])->name('index');
        Route::post('/', [HelpCenterArticleController::class, 'store'])->name('store')->middleware('admin.permission:help_center.manage');
        Route::get('/{article:id}/edit', [HelpCenterArticleController::class, 'edit'])->name('edit');
        Route::put('/{article:id}', [HelpCenterArticleController::class, 'update'])->name('update')->middleware('admin.permission:help_center.manage');
        Route::delete('/{article:id}', [HelpCenterArticleController::class, 'destroy'])->name('destroy')->middleware('admin.permission:help_center.manage');
        Route::post('/{article:id}/feature', [HelpCenterArticleController::class, 'feature'])->name('feature')->middleware('admin.permission:help_center.manage');
    });

    // ─── App Contexts (Platform Navigation) ──────────────────────────────────
    Route::prefix('app-contexts')->name('app-contexts.')->middleware('admin.permission:app_contexts.view')->group(function () {
        Route::get('/', [AppContextController::class, 'index'])->name('index');
        Route::get('/{context}', [AppContextController::class, 'show'])->name('show');
        Route::put('/{context}', [AppContextController::class, 'update'])->name('update');
        Route::post('/{context}/countries', [AppContextController::class, 'saveCountryAssignment'])->name('countries.save');
        Route::post('/{context}/nav', [AppContextController::class, 'saveNavItem'])->name('nav.save');
        Route::put('/{context}/nav/{item}', [AppContextController::class, 'updateNavItem'])->name('nav.update');
    });

    // ─── Documentation ────────────────────────────────────────────────────────
    Route::prefix('docs')->name('docs.')->group(function () {
        Route::get('/', [DocsController::class, 'index'])->name('index');

        // Panels
        Route::get('/panels/admin', [DocsController::class, 'adminPanel'])->name('panels.admin');
        Route::get('/panels/partner', [DocsController::class, 'partnerPanel'])->name('panels.partner');
        Route::get('/panels/marketer', [DocsController::class, 'marketerPanel'])->name('panels.marketer');
        Route::get('/panels/travel', [DocsController::class, 'travelPanel'])->name('panels.travel');
        Route::get('/panels/delivery', [DocsController::class, 'deliveryPanel'])->name('panels.delivery');
        Route::get('/panels/carrier', [DocsController::class, 'carrierPanel'])->name('panels.carrier');

        // Features
        Route::get('/features/order-lifecycle', [DocsController::class, 'orderLifecycle'])->name('features.order-lifecycle');
        Route::get('/features/shipping', [DocsController::class, 'shipping'])->name('features.shipping');
        Route::get('/features/warehouses', [DocsController::class, 'warehouses'])->name('features.warehouses');
        Route::get('/features/payments', [DocsController::class, 'payments'])->name('features.payments');
        Route::get('/features/page-builder', [DocsController::class, 'pageBuilder'])->name('features.page-builder');
        Route::get('/features/banners', [DocsController::class, 'banners'])->name('features.banners');
        Route::get('/features/ad-campaigns', [DocsController::class, 'adCampaigns'])->name('features.ad-campaigns');
        Route::get('/features/vendor-campaigns', [DocsController::class, 'vendorCampaigns'])->name('features.vendor-campaigns');
        Route::get('/features/marketer-campaigns', [DocsController::class, 'marketerCampaigns'])->name('features.marketer-campaigns');
        Route::get('/features/influencer-deals', [DocsController::class, 'influencerDeals'])->name('features.influencer-deals');
        Route::get('/features/secret-promotions', [DocsController::class, 'secretPromotions'])->name('features.secret-promotions');
        Route::get('/features/affiliate-codes', [DocsController::class, 'affiliateCodes'])->name('features.affiliate-codes');
        Route::get('/features/flash-sales', [DocsController::class, 'flashSales'])->name('features.flash-sales');
        Route::get('/features/finance', [DocsController::class, 'finance'])->name('features.finance');
        Route::get('/features/subsidy', [DocsController::class, 'subsidy'])->name('features.subsidy');
        Route::get('/features/packaging', [DocsController::class, 'packaging'])->name('features.packaging');
        Route::get('/features/content-pages', [DocsController::class, 'contentPages'])->name('features.content-pages');
        Route::get('/features/system-pages', [DocsController::class, 'systemPages'])->name('features.system-pages');
        Route::get('/features/roles', [DocsController::class, 'roles'])->name('features.roles');
        Route::get('/features/warranties', [DocsController::class, 'warranties'])->name('features.warranties');
        Route::get('/features/classifieds', [DocsController::class, 'classifieds'])->name('features.classifieds');
        Route::get('/features/travel', [DocsController::class, 'travelFeature'])->name('features.travel');

        // Internal developer docs (moved out of public/docs; admin login required).
        Route::redirect('/internal', '/docs/internal/index.html');
        Route::get('/internal/{page}', [DocsController::class, 'internal'])
            ->where('page', '[a-z0-9-]+\.html')
            ->name('internal');
    });

}); // end auth.admin middleware group
