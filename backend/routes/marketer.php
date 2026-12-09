<?php

use App\Http\Controllers\Ai\AiAssistController;
use App\Http\Controllers\Marketer\AdPackageController;
use App\Http\Controllers\Marketer\AuthController;
use App\Http\Controllers\Marketer\CampaignController;
use App\Http\Controllers\Marketer\ChallengeController as MarketerChallengeController;
use App\Http\Controllers\Marketer\ClassifiedInquiryController;
use App\Http\Controllers\Marketer\ClassifiedListingController;
use App\Http\Controllers\Marketer\ContractController;
use App\Http\Controllers\Marketer\ConversationController;
use App\Http\Controllers\Marketer\CouponParticipationController;
use App\Http\Controllers\Marketer\DashboardController;
use App\Http\Controllers\Marketer\ExclusiveContractController;
use App\Http\Controllers\Marketer\FinanceController;
use App\Http\Controllers\Marketer\FlashSaleController;
use App\Http\Controllers\Marketer\InventoryController;
use App\Http\Controllers\Marketer\InvitationController;
use App\Http\Controllers\Marketer\InvitationWhatsAppController;
use App\Http\Controllers\Marketer\ListingController;
use App\Http\Controllers\Marketer\OffersMarketController;
use App\Http\Controllers\Marketer\OnboardingController;
use App\Http\Controllers\Marketer\OrderController;
use App\Http\Controllers\Marketer\ProductRequestController;
use App\Http\Controllers\Marketer\ProfileController;
use App\Http\Controllers\Marketer\PromoteBookingController;
use App\Http\Controllers\Marketer\PromoteController;
use App\Http\Controllers\Marketer\ReportController;
use App\Http\Controllers\Marketer\SampleController;
use App\Http\Controllers\Marketer\SpecialRequestController;
use App\Http\Controllers\Marketer\SupportController;
use App\Http\Controllers\Marketer\WantedListingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Partner\CampaignPopupController;
use App\Http\Controllers\Partner\ListingPromotionController;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Broadcast::routes(['middleware' => ['web', 'auth.marketer'], 'guard' => 'marketer']);

// ── Locale switcher ───────────────────────────────────────────────────────
Route::middleware('web')
    ->post('/locale/switch', function (Request $request) {
        $locale = $request->input('locale');
        abort_unless(in_array($locale, config('app.available_locales', ['ar', 'en'])), 422);
        $request->session()->put([
            'locale' => $locale,
            'locale_override' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
        ]);
        Carbon::setLocale($locale);
        App::setLocale($locale);

        return back();
    })->name('locale.switch');

Route::redirect('/', '/dashboard')->name('home');

Route::middleware('web')->group(function () {

    // ── Guest routes ──────────────────────────────────────────────────────
    Route::middleware('guest:marketer')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.post');

        Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthController::class, 'register'])->name('register.post');

        Route::get('/forgot-password', [AuthController::class, 'forgotPassword'])->name('auth.forgot');
        Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('auth.forgot.send');
        Route::get('/reset-password/{token}', [AuthController::class, 'resetPassword'])->name('auth.reset');
        Route::post('/reset-password', [AuthController::class, 'updatePassword'])->name('auth.reset.update');
    });

    // ── WhatsApp accept/reject links (signed, no login) ────────────────────
    Route::middleware('signed')->prefix('invitations/{invitation}/whatsapp')->name('invitations.whatsapp.')->group(function () {
        Route::get('/', [InvitationWhatsAppController::class, 'show'])->name('show');
        Route::post('/', [InvitationWhatsAppController::class, 'respond'])->name('respond');
        Route::get('/accept', [InvitationWhatsAppController::class, 'confirmAccept'])->name('accept');
        Route::post('/accept', [InvitationWhatsAppController::class, 'accept'])->name('accept.post');
        Route::get('/reject', [InvitationWhatsAppController::class, 'confirmReject'])->name('reject');
        Route::post('/reject', [InvitationWhatsAppController::class, 'reject'])->name('reject.post');
    });

    // ── Authenticated routes ───────────────────────────────────────────────
    Route::middleware('auth.marketer')->group(function () {

        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::prefix('onboarding')->name('onboarding.')->group(function () {
            Route::get('/', [OnboardingController::class, 'index'])->name('index');
            Route::post('/job-type', [OnboardingController::class, 'saveJobType'])->name('job-type');
            Route::get('/profile', [OnboardingController::class, 'profileForm'])->name('profile');
            Route::post('/profile', [OnboardingController::class, 'saveProfile'])->name('profile.save');
        });

        // Dashboard / statistics
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Special requests (broker specialization matches)
        Route::prefix('special-requests')->name('special-requests.')->group(function () {
            Route::get('/', [SpecialRequestController::class, 'index'])->name('index');
            Route::patch('{id}/start', [SpecialRequestController::class, 'start'])->name('start');
            Route::get('{id}', [SpecialRequestController::class, 'show'])->name('show');
        });

        // Notifications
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

        // Profile
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/ad-price', [ProfileController::class, 'updateAdPrice'])->name('profile.ad-price.update');

        // Campaign invitations
        Route::prefix('invitations')->name('invitations.')->group(function () {
            Route::get('/', [InvitationController::class, 'index'])->name('index');
            Route::post('/{invitation}/accept', [InvitationController::class, 'accept'])->name('accept');
            Route::post('/{invitation}/reject', [InvitationController::class, 'reject'])->name('reject');
        });

        // Coupon participation invitations (client feature #3.2)
        Route::prefix('coupon-participation')->name('coupon-participation.')->group(function () {
            Route::get('/', [CouponParticipationController::class, 'index'])->name('index');
            Route::post('/{invitation}', [CouponParticipationController::class, 'store'])->name('store');
        });

        // Classified listings (open market ads)
        Route::prefix('classified-listings')->name('classified-listings.')->group(function () {
            Route::get('/', [ClassifiedListingController::class, 'index'])->name('index');
            Route::get('/create', [ClassifiedListingController::class, 'create'])->name('create');
            Route::post('/', [ClassifiedListingController::class, 'store'])->name('store');
            Route::get('/{listing}', [ClassifiedListingController::class, 'show'])->name('show');
            Route::get('/{listing}/edit', [ClassifiedListingController::class, 'edit'])->name('edit');
            Route::put('/{listing}', [ClassifiedListingController::class, 'update'])->name('update');
            Route::delete('/{listing}', [ClassifiedListingController::class, 'destroy'])->name('destroy');
            Route::post('/{listing}/toggle', [ClassifiedListingController::class, 'toggleStatus'])->name('toggle');
        });

        // Received inquiries
        Route::prefix('classified-inquiries')->name('classified-inquiries.')->group(function () {
            Route::get('/', [ClassifiedInquiryController::class, 'index'])->name('index');
            Route::get('/{inquiry}', [ClassifiedInquiryController::class, 'show'])->name('show');
            Route::patch('/{inquiry}/close', [ClassifiedInquiryController::class, 'close'])->name('close');
        });

        Route::prefix('conversations')->name('conversations.')->group(function () {
            Route::get('/', [ConversationController::class, 'index'])->name('index');
            Route::post('/', [ConversationController::class, 'store'])->name('store');
            Route::get('/unread-count', [ConversationController::class, 'unreadCount'])->name('unread-count');
            Route::get('/{conversation}', [ConversationController::class, 'show'])->name('show');
            Route::post('/{conversation}/messages', [ConversationController::class, 'sendMessage'])->name('message');
        });

        // Wanted listings
        Route::prefix('wanted-listings')->name('wanted-listings.')->group(function () {
            Route::get('/', [WantedListingController::class, 'index'])->name('index');
            Route::get('/create', [WantedListingController::class, 'create'])->name('create');
            Route::post('/', [WantedListingController::class, 'store'])->name('store');
            Route::delete('/{wanted}', [WantedListingController::class, 'destroy'])->name('destroy');
        });

        // Exclusive contracts (read-only)
        Route::prefix('exclusive-contracts')->name('exclusive-contracts.')->group(function () {
            Route::get('/', [ExclusiveContractController::class, 'index'])->name('index');
            Route::get('/{contract}', [ExclusiveContractController::class, 'show'])->name('show');
            Route::get('/{contract}/download', [ExclusiveContractController::class, 'download'])->name('download');
        });

        // Ad packages (Nawy packages)
        Route::prefix('ad-packages')->name('ad-packages.')->group(function () {
            Route::get('/', [AdPackageController::class, 'index'])->name('index');
            Route::get('/success', [AdPackageController::class, 'success'])->name('success');
            Route::get('/contract/{package}', [AdPackageController::class, 'contract'])->name('contract');
            Route::post('/{package}/subscribe', [AdPackageController::class, 'subscribe'])->name('subscribe');
        });

        // Active campaigns (accepted invitations)
        // M2-02 challenges (tiered rewards)
        Route::get('/challenges', [MarketerChallengeController::class, 'index'])->name('challenges.index');

        // M2-01 offers market (open affiliate pool) + M2-05 classified opportunities
        Route::prefix('offers')->name('offers.')->group(function () {
            Route::get('/', [OffersMarketController::class, 'index'])->name('index');
            Route::get('/classifieds', [OffersMarketController::class, 'classifieds'])->name('classifieds');
            Route::get('/claimed/{invitation}', [OffersMarketController::class, 'claimed'])->whereUuid('invitation')->name('claimed');
            Route::get('/{campaign}', [OffersMarketController::class, 'show'])->whereUuid('campaign')->name('show');
            Route::post('/{campaign}/claim', [OffersMarketController::class, 'claim'])->whereUuid('campaign')->middleware('throttle:20,1')->name('claim');
            Route::get('/{campaign}/materials/{material}', [OffersMarketController::class, 'downloadMaterial'])->whereUuid('campaign')->name('materials.download');
        });

        Route::get('/campaigns/active', [CampaignController::class, 'active'])->name('campaigns.active');

        // Finished campaigns
        Route::get('/campaigns/finished', [CampaignController::class, 'finished'])->name('campaigns.finished');

        // P13: influencer-to-influencer promotion
        Route::get('/campaigns/peer-products', [CampaignController::class, 'peerProducts'])->name('campaigns.peer-products');
        Route::get('/campaigns/promoted-by-others', [CampaignController::class, 'promotedByOthers'])->name('campaigns.promoted-by-others');
        Route::get('/campaigns/{invitation}', [CampaignController::class, 'show'])->whereUuid('invitation')->name('campaigns.show');

        // Request a campaign (marketer proposes to promote a listing)
        Route::post('/campaigns/request', [CampaignController::class, 'request'])->name('campaigns.request');

        // Samples
        Route::get('/samples', [SampleController::class, 'index'])->name('samples.index');
        Route::post('/samples/{sample}/address', [SampleController::class, 'submitAddress'])->name('samples.address');
        Route::post('/samples/{sample}/received', [SampleController::class, 'confirmReceipt'])->name('samples.received');

        // Orders (read-only — via referral conversions)
        Route::prefix('orders')->name('orders.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::get('/{orderId}', [OrderController::class, 'show'])->name('show');
        });

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        // Promotions engine: dashboard campaign popup (M2-17)
        Route::get('/campaign-popups', [CampaignPopupController::class, 'marketerIndex'])->name('campaign-popups.index');
        Route::get('/campaign-popups/{flashSale}/click', [CampaignPopupController::class, 'marketerClick'])->name('campaign-popups.click');

        // Listings management
        Route::prefix('listings')->name('listings.')->group(function () {
            Route::get('/', [ListingController::class, 'index'])->name('index');
            Route::get('/create', [ListingController::class, 'create'])->name('create');
            Route::post('/', [ListingController::class, 'store'])->name('store');
            Route::get('/search-products', [ListingController::class, 'searchProducts'])->name('search-products');
            Route::get('/{listing}', [ListingController::class, 'show'])->name('show');
            Route::get('/{listing}/edit', [ListingController::class, 'edit'])->name('edit');
            Route::put('/{listing}', [ListingController::class, 'update'])->name('update');
            Route::post('/{listing}/adjust-stock', [ListingController::class, 'adjustStock'])->name('adjust-stock');
            // Promotions engine: Nawy promotions opt-in (M2-12) + quantity offers (M2-03)
            Route::put('/{listing}/promo-consent', [ListingPromotionController::class, 'updateMarketerConsent'])->name('promo-consent.update');
            Route::put('/{listing}/quantity-offers', [ListingPromotionController::class, 'updateMarketerOffers'])->name('quantity-offers.update');
            Route::post('/{listing}/resubmit', [ListingController::class, 'resubmit'])->name('resubmit');
            Route::post('/{listing}/toggle-status', [ListingController::class, 'toggleStatus'])->name('toggle-status');
            Route::patch('/{listing}/price', [ListingController::class, 'updatePrice'])->name('update-price');
            Route::get('/{listing}/promo-badges', [ListingController::class, 'promoBadges'])->name('promo-badges.edit');
            Route::put('/{listing}/promo-badges', [ListingController::class, 'updatePromoBadges'])->name('promo-badges.update');
            Route::delete('/{listing}', [ListingController::class, 'destroy'])->name('destroy');
        });

        // AI assist in forms (M2-09 writing/translation, M2-35 category/price suggestions, insights)
        Route::prefix('ai-assist')->name('ai-assist.')->middleware('throttle:60,60')->controller(AiAssistController::class)->group(function () {
            Route::get('/status', 'status')->name('status');
            Route::post('/write', 'write')->name('write');
            Route::post('/translate', 'translate')->name('translate');
            Route::post('/improve', 'improve')->name('improve');
            Route::post('/categorise', 'categorise')->name('categorise');
            Route::post('/pricing', 'pricing')->name('pricing');
            Route::post('/suggestions/{suggestion}/resolve', 'resolve')->whereUuid('suggestion')->name('resolve');
            Route::match(['get', 'post'], '/insights', 'insights')->name('insights');
        });

        // Product requests (ask for a catalog product missing when adding a listing)
        Route::prefix('product-requests')->name('product-requests.')->controller(ProductRequestController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            // Client item 14: the admin product form (images, variants, category attributes) for marketers
            Route::post('/validate/{productRequest?}', 'validateSubmission')->name('validate')->whereUuid('productRequest');
            Route::post('/upload-image', 'uploadImage')->name('upload-image');
            Route::delete('/delete-image/{mediaId}', 'deleteImage')->name('delete-image')->whereUuid('mediaId');
            Route::post('/generate-variants', 'generateVariants')->name('generate-variants');
            Route::get('/category-attributes/{category}', 'categoryAttributes')->name('category-attributes')->whereUuid('category');
            Route::get('/{productRequest}', 'show')->name('show')->whereUuid('productRequest');
            Route::get('/{productRequest}/edit', 'edit')->name('edit')->whereUuid('productRequest');
            Route::put('/{productRequest}', 'update')->name('update')->whereUuid('productRequest');
            Route::post('/{productRequest}/cancel', 'cancel')->name('cancel')->whereUuid('productRequest');
        });

        // enhancement.md P-16: onboarding contract acceptance gate.
        Route::get('/contract', [ContractController::class, 'show'])->name('contract.show');
        Route::post('/contract/accept', [ContractController::class, 'accept'])->name('contract.accept');
        Route::get('/contract/versions/{version}/download', [ContractController::class, 'download'])->name('contract.download');
        Route::get('/contracts', [ContractController::class, 'index'])->name('contracts.index');
        Route::get('/contracts/collaboration/{contract}', [ContractController::class, 'collaboration'])->name('contracts.collaboration');
        Route::get('/contracts/collaboration/{contract}/file', [ContractController::class, 'collaborationFile'])->name('contracts.collaboration-file');

        // Finance: commissions, wallet, payout (withdrawal) requests
        Route::prefix('finance')->name('finance.')->group(function () {
            Route::get('/commissions', [FinanceController::class, 'commissions'])->name('commissions');
            Route::get('/wallet', [FinanceController::class, 'wallet'])->name('wallet');
            Route::post('/wallet/withdraw', [FinanceController::class, 'requestWithdrawal'])->name('wallet.withdraw');
        });

        // Promote: paid ad slot booking (AS-07)
        Route::prefix('promote')->name('promote.')->group(function () {
            Route::get('/', [PromoteController::class, 'index'])->name('index');
            Route::get('/slots/{slot}', [PromoteController::class, 'show'])->name('show');
            Route::get('/slots/{slot}/calendar', [PromoteController::class, 'calendar'])->name('calendar');
            Route::post('/slots/{slot}/quote', [PromoteController::class, 'quote'])->name('quote');
            Route::get('/destinations', [PromoteController::class, 'destinations'])->name('destinations');
            Route::get('/wallet-balance', [PromoteController::class, 'walletBalance'])->name('wallet-balance');

            Route::prefix('bookings')->name('bookings.')->group(function () {
                Route::get('/', [PromoteBookingController::class, 'index'])->name('index');
                Route::post('/datatable', [PromoteBookingController::class, 'datatable'])->name('datatable');
                Route::post('/', [PromoteBookingController::class, 'store'])->name('store');
                Route::get('/{booking}', [PromoteBookingController::class, 'show'])->name('show');
                Route::post('/{booking}/creative', [PromoteBookingController::class, 'uploadCreative'])->name('creative');
                Route::post('/{booking}/submit', [PromoteBookingController::class, 'submit'])->name('submit');
                Route::post('/{booking}/pay', [PromoteBookingController::class, 'pay'])->name('pay');
                Route::post('/{booking}/cancel', [PromoteBookingController::class, 'cancel'])->name('cancel');
                Route::get('/{booking}/stats', [PromoteBookingController::class, 'stats'])->name('stats');
            });
        });

        // Flash sale invitations
        Route::prefix('flash-sales')->name('flash-sales.')->group(function () {
            Route::get('/', [FlashSaleController::class, 'index'])->name('index');
            Route::post('/{invitation}/accept', [FlashSaleController::class, 'accept'])->name('accept');
            Route::post('/{invitation}/decline', [FlashSaleController::class, 'decline'])->name('decline');
        });

        // Inventory
        Route::prefix('inventory')->name('inventory.')->group(function () {
            Route::get('/', [InventoryController::class, 'index'])->name('index');
            Route::get('/low-stock', [InventoryController::class, 'lowStock'])->name('low-stock');
            Route::get('/out-of-stock', [InventoryController::class, 'outOfStock'])->name('out-of-stock');
        });

        // Support tickets
        Route::prefix('support')->name('support.')->group(function () {
            Route::get('/', [SupportController::class, 'index'])->name('index');
            Route::get('/create', [SupportController::class, 'create'])->name('create');
            Route::post('/', [SupportController::class, 'store'])->name('store');
            Route::get('/{ticketNumber}', [SupportController::class, 'show'])->name('show');
            Route::post('/{ticketNumber}/reply', [SupportController::class, 'reply'])->name('reply');
            Route::post('/{ticketNumber}/close', [SupportController::class, 'close'])->name('close');
        });
    });
});
