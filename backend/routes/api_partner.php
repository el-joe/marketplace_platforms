<?php

use App\Http\Controllers\Api\QrCodeController;
use App\Http\Controllers\Partner\Api\AuthController;
use App\Http\Controllers\Partner\Api\CampaignProposalController;
use App\Http\Controllers\Partner\Api\ClassifiedController;
use App\Http\Controllers\Partner\Api\CouponController;
use App\Http\Controllers\Partner\Api\DashboardController;
use App\Http\Controllers\Partner\Api\DeveloperController;
use App\Http\Controllers\Partner\Api\FinanceController;
use App\Http\Controllers\Partner\Api\InventoryController;
use App\Http\Controllers\Partner\Api\ListingController;
use App\Http\Controllers\Partner\Api\NotificationController;
use App\Http\Controllers\Partner\Api\OrderController;
use App\Http\Controllers\Partner\Api\PerformanceController;
use App\Http\Controllers\Partner\Api\ProductCustomAttributeController;
use App\Http\Controllers\Partner\Api\ProfileController;
use App\Http\Controllers\Partner\Api\ReturnController;
use App\Http\Controllers\Partner\Api\SupportTicketController;
use App\Http\Controllers\Partner\Api\TeamController;
use App\Http\Controllers\Partner\Api\WarehouseController;
use App\Http\Controllers\Partner\Api\WarrantyClaimController;
use App\Http\Controllers\Vendor;
use App\Http\Middleware\UseVendorJwtGuard;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Partner / Seller API — /api/partner/v1/... (the only vendor-facing API;
| the former /api/vendor/v1 routes were merged into this file).
| Partner-app routes: guard vendor_api (JWT — tymon/jwt-auth, VendorAdmin
|   model) or a static `vnd_` token, via vendor.dual.auth + vendor.api.active.
| Seller routes (block below): `vendor` guard rebound to JWT, see that block.
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function (): void {

    // ── Auth (public) ─────────────────────────────────────────────────────
    Route::prefix('auth')->name('partner.api.auth.')->group(function (): void {
        Route::post('login', [AuthController::class, 'login'])->name('login')
            ->middleware('throttle:10,1');
        Route::post('refresh-token', [AuthController::class, 'refresh'])->name('refresh');
    });

    /*
    |----------------------------------------------------------------------
    | Seller API (formerly /api/vendor/v1, merged here 2026-12-02)
    |----------------------------------------------------------------------
    | Controllers: App\Http\Controllers\Vendor\*. Route names keep their
    | original `vendor.*` names (referenced by app code and tests).
    | Guard: UseVendorJwtGuard rebinds the session `vendor` guard to JWT for
    | these routes only, so `auth('vendor')` resolves the same token the
    | partner-app routes accept (vendor_api). Static `vnd_` tokens are NOT
    | accepted here. Gates: vendor.auth → vendor.active → vendor.onboarded.
    |
    | Only paths the partner-app routes below do not already define are here
    | (on a method+path overlap the partner-app route was kept). This block is
    | registered first so its static paths (coupons/targeted,
    | classifieds/categories) are not captured by the partner {id} wildcards.
    */
    Route::middleware(UseVendorJwtGuard::class)->group(function (): void {

        // ── Auth (public) ─────────────────────────────────────────────────
        Route::prefix('auth')->name('vendor.auth.')->group(function (): void {
            Route::post('forgot-password', [Vendor\AuthController::class, 'forgotPassword'])->middleware('throttle:5,1')->name('forgot-password');
            Route::post('reset-password', [Vendor\AuthController::class, 'resetPassword'])->name('reset-password');
        });

        Route::middleware(['vendor.auth', 'vendor.active'])->group(function (): void {

            // ── Onboarding wizard (accessible before onboarding is complete) ──
            Route::prefix('onboarding')->name('vendor.onboarding.')->group(function (): void {
                Route::get('status', [Vendor\OnboardingController::class, 'status'])->name('status');
                Route::put('store-identity', [Vendor\OnboardingController::class, 'storeIdentity'])->name('store-identity');
                Route::put('business-details', [Vendor\OnboardingController::class, 'businessDetails'])->name('business-details');
                Route::post('documents', [Vendor\OnboardingController::class, 'uploadDocument'])->name('documents');
                Route::post('bank-account', [Vendor\OnboardingController::class, 'bankAccount'])->name('bank-account');
                Route::put('shipping-settings', [Vendor\OnboardingController::class, 'shippingSettings'])->name('shipping-settings');
                Route::post('complete', [Vendor\OnboardingController::class, 'complete'])->name('complete');
            });

            // ── Onboarded-only routes ─────────────────────────────────────
            Route::middleware('vendor.onboarded')->group(function (): void {

                // Profile
                Route::prefix('profile')->name('vendor.profile.')->group(function (): void {
                    Route::put('/', [Vendor\ProfileController::class, 'update'])->name('update');
                    Route::put('password', [Vendor\ProfileController::class, 'updatePassword'])->name('password');
                    Route::get('location', [Vendor\ProfileController::class, 'location'])->name('location');
                    Route::put('location', [Vendor\ProfileController::class, 'updateLocation'])->name('location.update');
                    Route::post('documents/{type}/reupload', [Vendor\ProfileController::class, 'reuploadDocument'])->name('documents.reupload');
                });

                // Team
                Route::put('team/{id}/toggle-active', [Vendor\TeamController::class, 'toggleActive'])->name('vendor.team.toggle-active');

                // Orders & fulfillment
                Route::get('orders/{subOrderNumber}/packing-slip', [Vendor\OrderController::class, 'packingSlip'])->name('vendor.orders.packing-slip');

                // Disputes (vendor side)
                Route::prefix('disputes')->name('vendor.disputes.')->group(function (): void {
                    Route::get('/', [Vendor\DisputeController::class, 'index'])->name('index');
                    Route::get('{disputeNumber}', [Vendor\DisputeController::class, 'show'])->name('show');
                    Route::post('{disputeNumber}/messages', [Vendor\DisputeController::class, 'addMessage'])->name('messages.store');
                    Route::post('{disputeNumber}/evidence', [Vendor\DisputeController::class, 'addEvidence'])->name('evidence.store');
                });

                // Returns (comment channel)
                Route::post('returns/{returnNumber}/messages', [Vendor\ReturnController::class, 'addMessage'])->name('vendor.returns.messages.store');

                // Listings
                Route::prefix('listings')->name('vendor.listings.')->group(function (): void {
                    Route::post('/', [Vendor\ListingController::class, 'store'])->name('store');
                    Route::put('{id}/price', [Vendor\ListingController::class, 'updatePrice'])->name('price');
                    Route::put('{id}/status', [Vendor\ListingController::class, 'updateStatus'])->name('status');
                    Route::get('{id}/shipping-methods', [Vendor\ListingController::class, 'availableShippingMethods'])->name('shipping-methods');
                    Route::put('{id}/shipping', [Vendor\ListingController::class, 'updateShipping'])->name('shipping');
                    Route::put('{id}/delivery-coverage', [Vendor\ListingController::class, 'updateDeliveryCoverage'])->name('delivery-coverage');
                    Route::put('{id}/promo-badges', [Vendor\ListingController::class, 'updatePromoBadges'])->name('promo-badges.update')->middleware('vendor.can:listings.edit');
                    Route::delete('{id}', [Vendor\ListingController::class, 'destroy'])->name('destroy');
                });

                // Coupons (vendor/product scope, vendor-owned only)
                Route::prefix('coupons')->name('vendor.coupons.')->group(function (): void {
                    Route::get('targeted', [Vendor\CouponController::class, 'targeted'])->name('targeted');
                    Route::put('{id}/toggle-active', [Vendor\CouponController::class, 'toggleActive'])->name('toggle-active');
                    Route::get('{id}/usage', [Vendor\CouponController::class, 'usages'])->name('usage');
                });

                // Coupon participation invitations (client feature #3.2)
                Route::prefix('coupon-participation')->name('vendor.coupon-participation.')->group(function (): void {
                    Route::get('/', [Vendor\CouponParticipationController::class, 'index'])->name('index');
                    Route::get('my-requests', [Vendor\CouponParticipationController::class, 'myRequests'])->name('my-requests');
                    Route::post('{invitation}/requests', [Vendor\CouponParticipationController::class, 'store'])->name('store');
                });

                // Warehouses (vendor-owned only)
                Route::prefix('warehouses')->name('vendor.warehouses.')->group(function (): void {
                    Route::post('/', [Vendor\WarehouseController::class, 'store'])->name('store');
                    Route::put('{id}', [Vendor\WarehouseController::class, 'update'])->name('update');
                    Route::delete('{id}', [Vendor\WarehouseController::class, 'destroy'])->name('destroy');
                });

                // Inventory & transfers
                Route::prefix('inventory')->name('vendor.inventory.')->group(function (): void {
                    Route::post('{id}/adjust', [Vendor\InventoryController::class, 'adjust'])->name('adjust');

                    Route::prefix('transfers')->name('transfers.')->group(function (): void {
                        Route::post('/', [Vendor\InventoryController::class, 'transferStore'])->name('store');
                        Route::post('{transferNumber}/ship', [Vendor\InventoryController::class, 'transferShip'])->name('ship');
                        Route::post('{transferNumber}/cancel', [Vendor\InventoryController::class, 'transferCancel'])->name('cancel');
                    });
                });

                // Finance & payouts (no writes to ledger_entries or commissions)
                Route::prefix('finance')->name('vendor.finance.')->group(function (): void {
                    Route::get('payouts/{id}/invoice', [Vendor\FinanceController::class, 'payoutInvoice'])->name('payouts.invoice');

                    Route::prefix('bank-accounts')->name('bank-accounts.')->group(function (): void {
                        Route::post('/', [Vendor\FinanceController::class, 'storeBankAccount'])->name('store');
                        Route::put('{id}/set-primary', [Vendor\FinanceController::class, 'setPrimaryBankAccount'])->name('set-primary');
                        Route::delete('{id}', [Vendor\FinanceController::class, 'deleteBankAccount'])->name('destroy');
                    });
                });

                // Flash sale participation (vendor-facing)
                Route::prefix('flash-sales')->name('vendor.flash-sales.')->group(function (): void {
                    Route::get('/', [Vendor\FlashSaleController::class, 'index'])->name('index');
                    Route::get('{id}', [Vendor\FlashSaleController::class, 'show'])->name('show');

                    Route::prefix('{id}/submissions')->name('submissions.')->group(function (): void {
                        Route::post('/', [Vendor\FlashSaleController::class, 'storeSubmission'])->name('store');
                        Route::put('{submission_id}', [Vendor\FlashSaleController::class, 'updateSubmission'])->name('update');
                        Route::delete('{submission_id}', [Vendor\FlashSaleController::class, 'destroySubmission'])->name('destroy');
                    });
                });

                // Ads / self-serve advertising
                Route::prefix('ads/campaigns')->name('vendor.ads.')->group(function (): void {
                    Route::get('/', [Vendor\AdCampaignController::class, 'index'])->name('index');
                    Route::post('/', [Vendor\AdCampaignController::class, 'store'])->name('store');
                    Route::get('{id}', [Vendor\AdCampaignController::class, 'show'])->name('show');
                    Route::put('{id}', [Vendor\AdCampaignController::class, 'update'])->name('update');
                    Route::delete('{id}', [Vendor\AdCampaignController::class, 'destroy'])->name('destroy');
                    Route::put('{id}/pause', [Vendor\AdCampaignController::class, 'pause'])->name('pause');
                    Route::put('{id}/resume', [Vendor\AdCampaignController::class, 'resume'])->name('resume');
                    Route::get('{id}/performance', [Vendor\AdCampaignController::class, 'performance'])->name('performance');
                    Route::get('{id}/quality-score', [Vendor\AdCampaignController::class, 'qualityScore'])->name('quality-score');
                });

                // Paid ad slots (AS-06) — vendor booking of admin-managed placements/page-block slots
                Route::prefix('ad-slots')->name('vendor.ad-slots.')->group(function (): void {
                    Route::get('/', [Vendor\AdSlotController::class, 'index'])->name('index');
                    Route::get('destinations', [Vendor\AdSlotController::class, 'destinations'])->name('destinations'); // before {id}
                    Route::get('{id}', [Vendor\AdSlotController::class, 'show'])->name('show');
                    Route::get('{id}/calendar', [Vendor\AdSlotController::class, 'calendar'])->name('calendar'); // ?month=YYYY-MM
                    Route::post('{id}/quote', [Vendor\AdSlotController::class, 'quote'])->name('quote');
                });
                Route::prefix('ad-bookings')->name('vendor.ad-bookings.')->group(function (): void {
                    Route::get('/', [Vendor\AdBookingController::class, 'index'])->name('index'); // ?status=
                    Route::post('/', [Vendor\AdBookingController::class, 'store'])->name('store');
                    Route::get('{id}', [Vendor\AdBookingController::class, 'show'])->name('show');
                    Route::post('{id}/creative', [Vendor\AdBookingController::class, 'uploadCreative'])->name('creative'); // multipart
                    Route::post('{id}/submit', [Vendor\AdBookingController::class, 'submit'])->name('submit');
                    Route::post('{id}/pay', [Vendor\AdBookingController::class, 'pay'])->name('pay');
                    Route::post('{id}/cancel', [Vendor\AdBookingController::class, 'cancel'])->name('cancel');
                    Route::get('{id}/stats', [Vendor\AdBookingController::class, 'stats'])->name('stats');
                });

                // Category contracts: signed once per template version, shared across all of the vendor's listings
                Route::prefix('contracts')->name('vendor.contracts.')->group(function (): void {
                    Route::get('pending', [Vendor\ContractController::class, 'pending'])->name('pending');
                    Route::get('check-category', [Vendor\ContractController::class, 'checkCategory'])->name('check-category');
                    Route::post('{templateId}/accept', [Vendor\ContractController::class, 'accept'])->name('accept');
                });

                // Legal documents: Seller Agreement state, acceptance, and the vendor's signed copies
                Route::prefix('legal')->name('vendor.legal.')->group(function (): void {
                    Route::get('agreement', [Vendor\ContractController::class, 'agreement'])->name('agreement');
                    Route::post('agreement/accept', [Vendor\ContractController::class, 'acceptAgreement'])->name('agreement.accept');
                    Route::get('documents', [Vendor\ContractController::class, 'documents'])->name('documents');
                    Route::get('templates/{template}/{language}', [Vendor\ContractController::class, 'templateFile'])->whereIn('language', ['ar', 'en'])->name('template-file');
                    Route::get('signed/{contract}/file', [Vendor\ContractController::class, 'signedFile'])->name('signed-file');
                });

                // Classified listings (vendor-owned)
                Route::prefix('classifieds')->name('vendor.classifieds.')->group(function (): void {
                    Route::get('categories', [Vendor\ClassifiedListingController::class, 'categories'])->name('categories');
                    Route::post('/', [Vendor\ClassifiedListingController::class, 'store'])->name('store');
                    Route::put('{id}', [Vendor\ClassifiedListingController::class, 'update'])->name('update');
                    Route::delete('{id}', [Vendor\ClassifiedListingController::class, 'destroy'])->name('destroy');
                    Route::get('{id}/contract', [Vendor\ClassifiedListingController::class, 'showContract'])->name('contract.show');
                    Route::post('{id}/contract/accept', [Vendor\ClassifiedListingController::class, 'acceptContract'])->name('contract.accept');
                    Route::put('{id}/pause', [Vendor\ClassifiedListingController::class, 'pause'])->name('pause');
                    Route::put('{id}/resume', [Vendor\ClassifiedListingController::class, 'resume'])->name('resume');
                    Route::put('{id}/mark-sold', [Vendor\ClassifiedListingController::class, 'markSold'])->name('mark-sold');
                    Route::put('{id}/unmark-sold', [Vendor\ClassifiedListingController::class, 'unmarkSold'])->name('unmark-sold');
                    Route::put('inquiries/{inquiryId}/status', [Vendor\ClassifiedListingController::class, 'updateInquiryStatus'])->name('inquiries.status');
                });

                // Support tickets (vendor-facing)
                Route::prefix('support/tickets')->name('vendor.support.tickets.')->group(function (): void {
                    Route::get('/', [Vendor\SupportTicketController::class, 'index'])->name('index');
                    Route::post('/', [Vendor\SupportTicketController::class, 'store'])->name('store');
                    Route::get('/{ticketNumber}', [Vendor\SupportTicketController::class, 'show'])->name('show');
                    Route::post('/{ticketNumber}/messages', [Vendor\SupportTicketController::class, 'addMessage'])->name('messages.store');
                    Route::put('/{ticketNumber}/rate', [Vendor\SupportTicketController::class, 'rate'])->name('rate');
                });

                // Branded QR code downloads — vendor downloads QR for their own products/store
                Route::prefix('qr')->name('vendor.qr.')->group(function (): void {
                    Route::get('/store', [QrCodeController::class, 'myVendorStore'])->name('store');
                    Route::get('/products/{slug}', [QrCodeController::class, 'product'])->name('product');
                });
            });
        });
    });

    // ── Authenticated + Active ────────────────────────────────────────────
    Route::middleware(['vendor.dual.auth', 'vendor.api.active'])->group(function (): void {

        // Auth
        Route::prefix('auth')->name('partner.api.auth.')->group(function (): void {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('me', [AuthController::class, 'me'])->name('me');
            Route::post('device-token', [AuthController::class, 'registerDeviceToken'])->name('device-token.store');
            Route::delete('device-token', [AuthController::class, 'removeDeviceToken'])->name('device-token.destroy');
        });

        // Dashboard / Home
        Route::get('dashboard', [DashboardController::class, 'index'])->name('partner.api.dashboard');

        // Notifications
        Route::prefix('notifications')->name('partner.api.notifications.')->group(function (): void {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
            Route::put('read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
            Route::put('{id}/read', [NotificationController::class, 'markRead'])->name('read');
        });

        // Orders
        Route::prefix('orders')->name('partner.api.orders.')->group(function (): void {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::get('{subOrderNumber}', [OrderController::class, 'show'])->name('show');
            Route::post('{subOrderNumber}/confirm', [OrderController::class, 'confirm'])->name('confirm');
            Route::post('{subOrderNumber}/ship', [OrderController::class, 'ship'])->name('ship');
            Route::post('{subOrderNumber}/out-for-delivery', [OrderController::class, 'markOutForDelivery'])->name('out-for-delivery');
            Route::post('{subOrderNumber}/deliver', [OrderController::class, 'markDelivered'])->name('deliver');
            Route::post('{subOrderNumber}/cancel', [OrderController::class, 'cancel'])->name('cancel');
        });

        // Returns
        Route::prefix('returns')->name('partner.api.returns.')->group(function (): void {
            Route::get('/', [ReturnController::class, 'index'])->name('index');
            Route::get('{returnNumber}', [ReturnController::class, 'show'])->name('show');
            Route::post('{returnNumber}/approve', [ReturnController::class, 'approve'])->name('approve');
            Route::post('{returnNumber}/reject', [ReturnController::class, 'reject'])->name('reject');
        });

        // Warranty Claims (read-only)
        Route::prefix('warranty-claims')->name('partner.api.warranty.')->group(function (): void {
            Route::get('/', [WarrantyClaimController::class, 'index'])->name('index');
            Route::get('{id}', [WarrantyClaimController::class, 'show'])->name('show');
        });

        // Listings
        Route::prefix('listings')->name('partner.api.listings.')->group(function (): void {
            Route::get('/', [ListingController::class, 'index'])->name('index');
            Route::get('{id}/promo-badges', [ListingController::class, 'promoBadges'])->name('promo-badges');
            Route::post('{id}/toggle-status', [ListingController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('{id}/update-price', [ListingController::class, 'updatePrice'])->name('update-price');
            Route::post('{id}/adjust-stock', [ListingController::class, 'adjustStock'])->name('adjust-stock');
            Route::get('{id}', [ListingController::class, 'show'])->name('show');
        });

        // Coupons
        Route::prefix('coupons')->name('partner.api.coupons.')->group(function (): void {
            Route::get('/', [CouponController::class, 'index'])->name('index');
            Route::post('/', [CouponController::class, 'store'])->name('store');
            Route::get('{id}', [CouponController::class, 'show'])->name('show');
            Route::put('{id}', [CouponController::class, 'update'])->name('update');
            Route::post('{id}/toggle-status', [CouponController::class, 'toggleStatus'])->name('toggle-status');
            Route::delete('{id}', [CouponController::class, 'destroy'])->name('destroy');
        });

        // Campaign proposals (M2-18) — product vendors with campaigns.manage (checked in the controller)
        Route::prefix('campaign-proposals')->name('partner.api.campaign-proposals.')->group(function (): void {
            Route::get('/', [CampaignProposalController::class, 'index'])->name('index');
            Route::get('form-data', [CampaignProposalController::class, 'formData'])->name('form-data');
            Route::post('/', [CampaignProposalController::class, 'store'])->name('store');
            Route::get('{proposal}', [CampaignProposalController::class, 'show'])->name('show')->whereUuid('proposal');
            Route::put('{proposal}', [CampaignProposalController::class, 'update'])->name('update')->whereUuid('proposal');
            Route::post('{proposal}/withdraw', [CampaignProposalController::class, 'withdraw'])->name('withdraw')->whereUuid('proposal');
            Route::post('{proposal}/messages', [CampaignProposalController::class, 'message'])->name('messages')->whereUuid('proposal');
        });

        // Product custom attributes (shared per-product, order-scoped fields).
        // Ownership: vendor must have >=1 active listing on the product (not exclusive).
        Route::prefix('products/{product}/custom-attributes')->name('partner.api.products.custom-attributes.')->group(function (): void {
            Route::get('/', [ProductCustomAttributeController::class, 'index'])->name('index');
            Route::post('/', [ProductCustomAttributeController::class, 'store'])->name('store');
            Route::put('{customAttribute}', [ProductCustomAttributeController::class, 'update'])->name('update');
            Route::delete('{customAttribute}', [ProductCustomAttributeController::class, 'destroy'])->name('destroy');
        });
        Route::post('products/{product}/size-guide', [ProductCustomAttributeController::class, 'sizeGuide'])
            ->name('partner.api.products.size-guide');
        Route::post('products/{product}/toggle-custom-attributes', [ProductCustomAttributeController::class, 'toggle'])
            ->name('partner.api.products.toggle-custom-attributes');

        // Inventory (read-only)
        Route::prefix('inventory')->name('partner.api.inventory.')->group(function (): void {
            Route::get('/', [InventoryController::class, 'index'])->name('index');
            Route::get('{id}/movements', [InventoryController::class, 'movements'])->name('movements');
            Route::prefix('transfers')->name('transfers.')->group(function (): void {
                Route::get('/', [InventoryController::class, 'transferIndex'])->name('index');
                Route::get('{transferNumber}', [InventoryController::class, 'transferShow'])->name('show');
            });
        });

        // Warehouses (read-only)
        Route::prefix('warehouses')->name('partner.api.warehouses.')->group(function (): void {
            Route::get('/', [WarehouseController::class, 'index'])->name('index');
        });

        // My Classifieds (read-only)
        Route::prefix('classifieds')->name('partner.api.classifieds.')->group(function (): void {
            Route::get('/', [ClassifiedController::class, 'index'])->name('index');
            Route::get('{id}', [ClassifiedController::class, 'show'])->name('show');
            Route::get('{id}/inquiries', [ClassifiedController::class, 'inquiries'])->name('inquiries');
        });

        // Performance (read-only)
        Route::prefix('performance')->name('partner.api.performance.')->group(function (): void {
            Route::get('/', [PerformanceController::class, 'index'])->name('index');
            Route::get('reviews', [PerformanceController::class, 'reviews'])->name('reviews');
        });

        // Finance (read-only)
        Route::prefix('finance')->name('partner.api.finance.')->group(function (): void {
            Route::get('summary', [FinanceController::class, 'summary'])->name('summary');
            Route::get('transactions', [FinanceController::class, 'transactions'])->name('transactions');
            Route::get('ledger', [FinanceController::class, 'ledger'])->name('ledger');
            Route::get('commission-rates', [FinanceController::class, 'commissionRates'])->name('commission-rates');
            Route::get('sales-report', [FinanceController::class, 'salesReport'])->name('sales-report');
            Route::prefix('payouts')->name('payouts.')->group(function (): void {
                Route::get('/', [FinanceController::class, 'payouts'])->name('index');
                Route::get('{id}', [FinanceController::class, 'showPayout'])->name('show');
            });
            Route::get('bank-accounts', [FinanceController::class, 'bankAccounts'])->name('bank-accounts');
        });

        // Profile + Documents (read-only)
        Route::prefix('profile')->name('partner.api.profile.')->group(function (): void {
            Route::get('/', [ProfileController::class, 'show'])->name('show');
            Route::get('documents', [ProfileController::class, 'documents'])->name('documents');
        });

        // Support Tickets
        Route::prefix('support-tickets')->name('partner.api.support.')->group(function (): void {
            Route::get('/', [SupportTicketController::class, 'index'])->name('index');
            Route::post('/', [SupportTicketController::class, 'store'])->name('store');
            Route::get('{ticketNumber}', [SupportTicketController::class, 'show'])->name('show');
            Route::post('{ticketNumber}/replies', [SupportTicketController::class, 'reply'])->name('reply');
        });

        // Team management
        Route::prefix('team')->name('partner.api.team.')->group(function (): void {
            Route::get('/', [TeamController::class, 'index'])->name('index');
            Route::post('/', [TeamController::class, 'store'])->name('store');
            Route::put('{memberId}', [TeamController::class, 'update'])->name('update');
            Route::delete('{memberId}', [TeamController::class, 'destroy'])->name('destroy');
        });

        // Developer — API token management (JWT auth only; static tokens cannot manage tokens)
        Route::prefix('developer')->name('partner.api.developer.')->group(function (): void {
            Route::get('tokens', [DeveloperController::class, 'index'])->name('tokens.index');
            Route::post('tokens', [DeveloperController::class, 'store'])->name('tokens.store')
                ->middleware('throttle:10,1');
            Route::delete('tokens/{id}', [DeveloperController::class, 'destroy'])->name('tokens.destroy');
        });
    });
});
