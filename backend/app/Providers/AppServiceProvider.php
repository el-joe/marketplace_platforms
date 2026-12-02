<?php

namespace App\Providers;

use App\Auth\TravelAgencyUserProvider;
use App\Contracts\WhatsAppGateway;
use App\Events\ListingStockChanged;
use App\Events\SubOrderDelivered;
use App\Events\SubOrderPlaced;
use App\Events\SubOrderShipped;
use App\Http\View\Composers\TravelAgencySidebarComposer;
use App\Listeners\CaptureCodOnDelivery;
use App\Listeners\InvalidateVendorDashboardCache;
use App\Listeners\NotifyCustomerOnShipment;
use App\Listeners\PauseCampaignsOnLowStock;
use App\Listeners\RebuildBuyBoxOnStockChange;
use App\Listeners\SyncListingStockStatus;
use App\Listeners\SyncMarketerListingAvailabilityOnStock;
use App\Models\Address;
use App\Models\AdminListing;
use App\Models\ClassifiedInquiry;
use App\Models\ClassifiedListing;
use App\Models\Country;
use App\Models\Coupon;
use App\Models\DeliveryAgent;
use App\Models\DeliveryAssignment;
use App\Models\FlashSaleSubmission;
use App\Models\Marketer;
use App\Models\MarketerConversation;
use App\Models\MarketerListing;
use App\Models\MarketerProfile;
use App\Models\OrderItem;
use App\Models\PaidAdBooking;
use App\Models\PaidAdSlot;
use App\Models\Payout;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Setting;
use App\Models\ShippingCompanySupervisor;
use App\Models\SubOrder;
use App\Models\Vendor;
use App\Models\VendorBankAccount;
use App\Models\VendorListing;
use App\Models\WarehouseInventory;
use App\Models\WarrantyPurchase;
use App\Notifications\Channels\CustomDatabaseChannel;
use App\Notifications\Channels\VendorPushChannel;
use App\Observers\AdminListingObserver;
use App\Observers\AiProductIndexObserver;
use App\Observers\CountryObserver;
use App\Observers\CouponObserver;
use App\Observers\FbnMinimumPriceOrderItemObserver;
use App\Observers\MarketerListingObserver;
use App\Observers\MarketerProfileObserver;
use App\Observers\ProductImageObserver;
use App\Observers\ProductObserver;
use App\Observers\RefundLoyaltyObserver;
use App\Observers\SubOrderObserver;
use App\Observers\VendorListingObserver;
use App\Observers\VendorObserver;
use App\Observers\WarrantyPurchaseObserver;
use App\Policies\AddressPolicy;
use App\Policies\AdSlotPolicy;
use App\Policies\CarrierAgentPolicy;
use App\Policies\ClassifiedInquiryPolicy;
use App\Policies\ClassifiedListingPolicy;
use App\Policies\DeliveryAssignmentPolicy;
use App\Policies\FlashSaleSubmissionPolicy;
use App\Policies\PaidAdBookingPolicy;
use App\Policies\PayoutPolicy;
use App\Policies\ReturnRequestPolicy;
use App\Policies\SubOrderPolicy;
use App\Policies\SupervisorPolicy;
use App\Policies\VendorBankAccountPolicy;
use App\Policies\VendorListingPolicy;
use App\Policies\WarehouseInventoryPolicy;
use App\Services\AppContextService;
use App\Services\Carrier\CarrierFCMService;
use App\Services\Customer\CheckoutCalculationService;
use App\Services\Customer\ListingIdentifierService;
use App\Services\Customer\ListingQueryService;
use App\Services\Customer\LoyaltyService;
use App\Services\Customer\UnifiedCategoryService;
use App\Services\Customer\UnifiedListingQueryService;
use App\Services\Delivery\DeliveryFCMService;
use App\Services\FlashSaleService;
use App\Services\GiftCardService;
use App\Services\Media\ListingImageResolver;
use App\Services\PageBuilder\Kinds\BlockKindRegistry;
use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use App\Services\Portal\JoinService;
use App\Services\PortalAnalytics\PortalTracker;
use App\Services\Promotions\CampaignLineResolver;
use App\Services\Promotions\CampaignLockService;
use App\Services\Promotions\QuantityOfferService;
use App\Services\Shared\PageBuilderService;
use App\Services\Shipping\ShippingCarrierFactory;
use App\Services\Trash\TrashRegistry;
use App\Services\Vendor\VendorFCMService;
use App\Services\WhatsAppService;
use App\Support\ServiceSettings;
use App\View\Components\Form\AsyncSelect;
use App\View\Components\Form\FileUpload;
use App\View\Components\Form\Input;
use App\View\Components\Form\PriceInput;
use App\View\Components\Form\RichEditor;
use App\View\Components\Form\Select;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ShippingCarrierFactory::class);
        $this->app->singleton(PortalTracker::class);
        $this->app->bind(WhatsAppGateway::class, WhatsAppService::class);
        $this->app->singleton(PageBuilderService::class);
        $this->app->singleton(SectionTemplateRegistry::class);
        $this->app->singleton(BlockKindRegistry::class);
        $this->app->singleton(ListingQueryService::class);
        $this->app->singleton(UnifiedListingQueryService::class);
        $this->app->singleton(ListingIdentifierService::class);
        $this->app->singleton(UnifiedCategoryService::class);
        $this->app->singleton(CheckoutCalculationService::class);
        // Scoped: holds a per-request cache of live flash-sale prices (reset per request and per queued job).
        $this->app->scoped(FlashSaleService::class);
        // Promotions engine (M2-03/12/15): per-request caches of campaign lines, quantity offers and listing locks.
        $this->app->scoped(CampaignLineResolver::class);
        $this->app->scoped(QuantityOfferService::class);
        $this->app->scoped(CampaignLockService::class);
        $this->app->singleton(VendorFCMService::class);
        $this->app->singleton(CarrierFCMService::class);
        $this->app->singleton(DeliveryFCMService::class);
        $this->app->singleton(GiftCardService::class);
        $this->app->singleton(AppContextService::class, fn () => new AppContextService);
        $this->app->singleton(LoyaltyService::class);
        $this->app->singleton(ListingImageResolver::class);

        // Replace Laravel's built-in DatabaseChannel with our custom one that
        // writes to the platform's non-standard notifications table schema
        // (has required `channel` enum column, no `updated_at` column).
        $this->app->bind(
            DatabaseChannel::class,
            CustomDatabaseChannel::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->applyMailSettingsFromDatabase();
        $this->applyServiceSettingsFromDatabase();
        $this->configurePublicContentRateLimiter();

        // enhancement.md P-20 task 2 asks for
        // Model::preventLazyLoading(!app()->isProduction()) to catch N+1
        // regressions. Tried it here: it throws LazyLoadingViolationException
        // in >=7 pre-existing, unrelated feature tests (e.g.
        // CheckoutPricingReconciliationTest via
        // ListingIdentifierService::buildListingRef() lazy-loading
        // VendorListing::productVariant) because lazy loading is relied on
        // throughout the wider codebase, not just in the home/page-builder
        // path this prompt touches. Enabling it globally would be a real
        // regression of "don't touch unrelated code", so it is intentionally
        // NOT enabled here. The N+1s this prompt targets (File::find() per
        // row, per-block relation loads) are fixed directly in
        // PageBuilderService below instead, and covered by query-count
        // assertions in tests/Feature/Customer/HomePageQueryCountTest.php.

        // enhancement.md P-22 task 5: log any single query over 500ms in
        // production only (a dev/test box running without the P-22 index
        // migration, or a cold-cache aggregate, would otherwise spam this).
        if ($this->app->isProduction()) {
            // whenQueryingForLongerThan() sums time across the whole request and
            // exposes no SQL, so listen per query to log the actual offender.
            DB::listen(function ($query) {
                if ($query->time > 500) {
                    Log::warning('Slow query detected (>500ms)', [
                        'connection' => $query->connectionName,
                        'time_ms' => round($query->time, 1),
                        'sql' => $query->sql,
                        'url' => request()?->fullUrl(),
                    ]);
                }
            });
        }

        Auth::provider('travel_agency_provider', function ($app, array $config) {
            return new TravelAgencyUserProvider($app['hash'], $config['model']);
        });

        Gate::before(function ($user, $ability) {
            if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
                return true;
            }

            return null;
        });

        Gate::policy(Address::class, AddressPolicy::class);
        Gate::policy(FlashSaleSubmission::class, FlashSaleSubmissionPolicy::class);
        Gate::policy(Payout::class, PayoutPolicy::class);
        Gate::policy(SubOrder::class, SubOrderPolicy::class);
        Gate::policy(VendorBankAccount::class, VendorBankAccountPolicy::class);
        Gate::policy(ReturnRequest::class, ReturnRequestPolicy::class);
        Gate::policy(VendorListing::class, VendorListingPolicy::class);
        Gate::policy(WarehouseInventory::class, WarehouseInventoryPolicy::class);
        Gate::policy(DeliveryAssignment::class, DeliveryAssignmentPolicy::class);
        Gate::policy(ShippingCompanySupervisor::class, SupervisorPolicy::class);
        Gate::policy(DeliveryAgent::class, CarrierAgentPolicy::class);
        Gate::policy(ClassifiedListing::class, ClassifiedListingPolicy::class);
        Gate::policy(ClassifiedInquiry::class, ClassifiedInquiryPolicy::class);
        Gate::policy(PaidAdSlot::class, AdSlotPolicy::class);
        Gate::policy(PaidAdBooking::class, PaidAdBookingPolicy::class);

        VendorListing::observe(VendorListingObserver::class);
        AdminListing::observe(AdminListingObserver::class);
        WarrantyPurchase::observe(WarrantyPurchaseObserver::class);
        SubOrder::observe(SubOrderObserver::class);
        Refund::observe(RefundLoyaltyObserver::class); // M1-02 points reversal on refunds
        Coupon::observe(CouponObserver::class);
        Country::observe(CountryObserver::class);
        ProductImage::observe(ProductImageObserver::class);
        MarketerListing::observe(MarketerListingObserver::class);
        Product::observe(ProductObserver::class);
        // M1-09: re-index product vectors (search by image / AI assistant) when names, category or images change.
        Product::observe(AiProductIndexObserver::class);
        ProductImage::observe(AiProductIndexObserver::class);
        Vendor::observe(VendorObserver::class);
        MarketerProfile::observe(MarketerProfileObserver::class);
        OrderItem::observe(FbnMinimumPriceOrderItemObserver::class); // M2-07 statement label
        app(TrashRegistry::class)->registerListeners(); // M2-25 trash bin

        Event::listen(SubOrderPlaced::class, InvalidateVendorDashboardCache::class);
        Event::listen(SubOrderShipped::class, NotifyCustomerOnShipment::class);
        Event::listen(SubOrderDelivered::class, CaptureCodOnDelivery::class);
        // enhancement.md P-13 task 4: keep listing.status in sync with
        // stock (active <-> out_of_stock) after any InventoryService
        // mutation.
        Event::listen(ListingStockChanged::class, SyncListingStockStatus::class);
        // enhancement.md P-14 task 4: pause/resume/complete campaigns
        // sourced from a listing as soon as its stock changes, instead of
        // only on MonitorCampaignStockJob's hourly sweep.
        Event::listen(ListingStockChanged::class, PauseCampaignsOnLowStock::class);
        // enhancement.md P-15 task 4: hide/unhide a marketer listing the
        // moment ITS source's stock crosses zero, independent of the
        // parent campaign's own pause/resume above. Registered after
        // SyncListingStockStatus so the source listing's status column is
        // already up to date when this runs.
        Event::listen(ListingStockChanged::class, SyncMarketerListingAvailabilityOnStock::class);
        // enhancement.md P-19 task 2: total_stock in product_country_buybox
        // must follow every stock mutation, not only the ones that flip a
        // listing's status (SyncListingStockStatus above only writes on a
        // status change).
        Event::listen(ListingStockChanged::class, RebuildBuyBoxOnStockChange::class);
        // enhancement.md P-09 task 2: warranty activation on delivery is
        // implemented in SubOrderObserver::updating() (fires on the same
        // status write that produces SubOrderDelivered, before this event's
        // listeners run) rather than as a second listener here — see that
        // observer for the D3 coverage-start rule.

        Notification::extend('push', function ($app) {
            return $app->make(VendorPushChannel::class);
        });

        // Hyphenated aliases used by admin Blade views (x-form-input etc.).
        Blade::component(Input::class, 'form-input');
        Blade::component(Select::class, 'form-select');
        Blade::component(PriceInput::class, 'form-price-input');
        Blade::component(AsyncSelect::class, 'form-async-select');
        Blade::component(RichEditor::class, 'form-rich-editor');
        Blade::component(FileUpload::class, 'form-file-upload');

        // x-file-upload (shorthand alias used in flash-sales view).
        Blade::component(FileUpload::class, 'file-upload');

        // Anonymous form components without a class-based counterpart.
        Blade::component('components.form.toggle', 'form-toggle');
        Blade::component('components.form.slug-input', 'form-slug-input');
        Blade::component('components.form.checkbox-group', 'form-checkbox-group');
        Blade::component('components.form.textarea', 'form-textarea');
        Blade::component('components.form.date-picker', 'form-date-picker');
        Blade::component('components.form.radio-group', 'form-radio-group');

        // Portal country switcher: one partial, one data source (JoinService) for every
        // portal page. Callers may still pass explicit `countries` / `currentCountry`.
        View::composer('portal.partials.country-switcher', function ($view): void {
            $data = $view->getData();
            $service = app(JoinService::class);
            $countries = $data['countries'] ?? $service->headerCountries();

            $view->with([
                'countries' => $countries,
                'currentCountry' => $data['currentCountry'] ?? $service->headerCountry($countries),
            ]);
        });

        // Marketer sidebar badges: null-safe (no marketer => zeros), two indexed counts.
        View::composer('layouts.marketer', function ($view): void {
            $marketerId = auth('marketer')->user()?->marketer?->id;
            $unreadMessages = 0;
            $unreadInquiries = 0;
            if ($marketerId) {
                $unreadMessages = MarketerConversation::where('marketer_id', $marketerId)
                    ->where('marketer_has_unread', true)->count();
                $unreadInquiries = ClassifiedInquiry::where('status', 'new')
                    ->whereHas('listing', fn ($q) => $q->where('seller_type', Marketer::class)->where('seller_id', $marketerId))
                    ->count();
            }
            $view->with(compact('unreadMessages', 'unreadInquiries'));
        });

        // Travel agency portal: shares the agency/owner-vs-member context and
        // pending-bookings / new-inquiries / open-tickets badge counts (cached 60s
        // per agency) with every view under the travel-agency.* namespace, including
        // the layout's sidebar.
        View::composer('travel-agency.*', TravelAgencySidebarComposer::class);
        View::composer('layouts.travel-agency', TravelAgencySidebarComposer::class);

        // Product detail routes: /products/{productSlug}/{variantSlug}
        // Binds the active Product by slug, then the active, non-deleted variant
        // belonging to that product. 404s early instead of leaking lookups into
        // every controller action that touches these routes.
        Route::bind('productSlug', function (string $value): Product {
            return Product::where('slug', $value)
                ->where('status', 'active')
                ->firstOrFail();
        });

        Route::bind('variantSlug', function (string $value, $route): ProductVariant {
            $product = $route->parameter('productSlug');

            if (! $product instanceof Product) {
                $product = Product::where('slug', $product)
                    ->where('status', 'active')
                    ->firstOrFail();
            }

            $variant = ProductVariant::where('product_id', $product->id)
                ->where('slug', $value)
                ->where('is_active', 1)
                ->whereNull('deleted_at')
                ->first();

            if (! $variant) {
                abort(404, 'Variant not found');
            }

            return $variant;
        });
    }

    /**
     * Mail transport and sender come from the settings table (Admin → Settings →
     * Integrations), not .env. Empty values fall back to config/mail.php.
     */
    private function applyMailSettingsFromDatabase(): void
    {
        try {
            $rows = Setting::where('key', 'like', 'mail\_%')->get()->keyBy('key');
        } catch (\Throwable) {
            return; // settings table not migrated yet (fresh install / CI)
        }

        $val = fn (string $key) => ($v = $rows->get($key)?->getRawValue()) === '' ? null : $v;

        if ($mailer = $val('mail_mailer')) {
            config(['mail.default' => $mailer]);
        }

        $encryption = $val('mail_encryption');
        config(array_filter([
            // Tolerate legacy values saved with a scheme ("https://smtp-relay.brevo.com").
            'mail.mailers.smtp.host' => ($h = $val('mail_host')) === null ? null : (preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', rtrim(trim($h), '/')) ?: null),
            'mail.mailers.smtp.port' => ($p = $val('mail_port')) ? (int) $p : null,
            'mail.mailers.smtp.scheme' => $encryption === null ? null : ($encryption === 'ssl' ? 'smtps' : 'smtp'),
            'mail.mailers.smtp.username' => $val('mail_username'),
            'mail.mailers.smtp.password' => $val('mail_password'),
            'mail.from.address' => $val('mail_from_address'),
            'mail.from.name' => $val('mail_from_name'),
        ], fn ($v) => $v !== null));
    }

    /**
     * Third-party service credentials/options are managed in Admin → Settings → Integrations (App\Support\ServiceSettings).
     * Every filled setting overrides its config('services.*') value; empty settings leave the config fallback.
     */
    private function applyServiceSettingsFromDatabase(): void
    {
        $definitions = ServiceSettings::all();

        try {
            $rows = Setting::whereIn('key', array_keys($definitions))->get()->keyBy('key');
        } catch (\Throwable) {
            return; // settings table not migrated yet (fresh install / CI)
        }

        $overrides = [];
        foreach ($definitions as $key => [$configPath]) {
            $value = $rows->get($key)?->getRawValue();

            if ($value !== null && $value !== '') {
                $overrides[$configPath] = is_string($value) ? trim($value) : $value;
            }
        }

        if ($overrides !== []) {
            config($overrides);
        }
    }

    /**
     * Cached, read-only public content (footer, ad popup) is fetched by the storefront's own server for
     * every server-rendered page, so a per-IP limit of 60/min would throttle the whole site once traffic
     * grows (QA B-03: "Too Many Attempts" replaced the cart page). Requests from the storefront server IPs
     * are not limited; everyone else gets a generous per-IP limit.
     */
    private function configurePublicContentRateLimiter(): void
    {
        RateLimiter::for('public-content', function (Request $request): Limit {
            $serverIps = array_filter(array_map('trim', explode(',', (string) setting('storefront_server_ips', '127.0.0.1,::1'))));

            if (in_array($request->ip(), $serverIps, true)) {
                return Limit::none();
            }

            return Limit::perMinute(600)->by($request->ip());
        });
    }
}
