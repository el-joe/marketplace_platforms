<?php

namespace App\Services;

use App\Enums\AdminListingStatus;
use App\Enums\ClassifiedListingStatus;
use App\Enums\DisputeStatus;
use App\Enums\ReturnRequestStatus;
use App\Enums\SupportTicketStatus;
use App\Enums\TravelPackageStatus;
use App\Enums\VendorGlobalStatus;
use App\Http\Middleware\CheckAdminPermission;
use App\Http\Middleware\VendorPermissionMiddleware;
use App\Models\AdminListing;
use App\Models\BookableUnit;
use App\Models\BrandRequest;
use App\Models\CartCardOffer;
use App\Models\ClassifiedListing;
use App\Models\Dispute;
use App\Models\Marketer;
use App\Models\MarketerCampaign;
use App\Models\Order;
use App\Models\PackagingSupplyRequest;
use App\Models\ProductRequest;
use App\Models\ReturnRequest;
use App\Models\SupportTicket;
use App\Models\TrashEntry;
use App\Models\TravelPackage;
use App\Models\Vendor;
use App\Models\VendorAcquisitionCommission;
use App\Models\VendorChangeRequest;
use App\Models\VendorContract;
use App\Models\VendorExceptionalZoneAlert;
use App\Models\VendorProductCertification;
use App\Models\WarrantyClaim;
use App\Models\WarrantyPlan;
use App\Models\WarrantyPurchase;
use App\Models\WishlistGroup;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

class NavigationService
{
    /**
     * Cache TTL for badge counts in seconds.
     */
    protected const BADGE_CACHE_TTL = 60;

    /**
     * Phase 2 admin hubs (owner-approved 2026-12-02): read-only landing pages that group existing
     * screens. The value is the any-of permission used by BOTH the hub route middleware
     * (routes/admin.php) and the hub's menu entry: exactly the union of the permissions the
     * linked screens' routes enforce, so whoever can open at least one linked screen can open the hub.
     *
     * @var array<string, string>
     */
    public const ADMIN_HUB_PERMISSIONS = [
        'finance' => 'payouts.view|delivery.view|wallets.view|transactions.view|ledger.view|analytics.view|warranty_plans.view|product_link_commission.view|subscriptions.view',
        'people' => 'customers.view|vendors.view|marketers.view|travel.view|delivery.view|shipping_companies.view|store_staff.manage|admins.view|roles.view',
        'reports' => 'analytics.view|ai.view|marketer_campaigns.view|payouts.view|pos_reports.view|fbn_min_price.view|products.view|portal_analytics.view|activity-log.view',
    ];

    /**
     * Screens each hub links to, by section. Every link reuses the existing menu item (same label,
     * icon, route and params) and is shown only when the viewer passes that route's own
     * admin.permission middleware (see adminCanOpenRoute()).
     *
     * @var array<string, array<string, list<string>>>
     */
    public const ADMIN_HUB_SECTIONS = [
        'finance' => [
            'money_out' => ['admin.payouts.index', 'admin.delivery.payouts.index', 'admin.wallets.withdrawals', 'admin.wallets.index'],
            'money_in' => ['admin.transactions.index', 'admin.transactions.refunds.index', 'admin.ledger.index', 'admin.delivery.cod-settlements.index', 'admin.wallets.cod-settlements'],
            'finance_reports' => ['admin.reports.financial.index', 'admin.warranty-purchases.index', 'admin.product-link-commission.index'],
            'subscriptions' => ['admin.subscriptions.index', 'admin.subscriptions.plans.index', 'admin.subscriptions.invoices.index'],
        ],
        'people' => [
            'buyers' => ['admin.customers.index'],
            'sellers' => ['admin.vendors.index', 'admin.vendor-applications.index', 'admin.marketers.index', 'admin.travel.agencies.index'],
            'delivery' => ['admin.delivery.agents.index', 'admin.shipping-companies.index'],
            'in_store' => ['admin.store-staff.index'],
            'platform_team' => ['admin.admins.index', 'admin.roles.index'],
        ],
        'reports' => [
            'overview' => ['admin.analytics.index', 'admin.ai.index'],
            'finance' => ['admin.reports.financial.index', 'admin.marketer-campaigns.financials'],
            'operations' => ['admin.carrier-scorecard.index', 'admin.pos-reports.index', 'admin.fbn.minimum-prices.index'],
            'catalog' => ['admin.bestsellers.index', 'admin.portal-analytics.index'],
            'audit' => ['admin.activity-log.index'],
        ],
    ];

    /**
     * URL of the first admin page the current user may open (null if none).
     */
    public function firstAccessibleAdminUrl(): ?string
    {
        // Original menu order on purpose: the redesign regroups the sidebar, but the page a
        // limited admin lands on after login must stay exactly what it was.
        foreach ($this->filterByPermissions($this->buildAdminNavigationGroups()) as $group) {
            foreach ($group['items'] as $item) {
                if (! empty($item['route']) && Route::has($item['route'])) {
                    try {
                        return route($item['route'], $item['route_params'] ?? []);
                    } catch (\Throwable $e) {
                        continue;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Build the admin sidebar navigation, filtered by permissions.
     *
     * @return array<int, array{group: string, icon: string, items: array<int, array<string, mixed>>}>
     */
    public function adminNavigation(): array
    {
        return $this->filterByPermissions($this->applyAdminInformationArchitecture($this->buildAdminNavigationGroups()));
    }

    /**
     * The original admin menu definition (every item, label, route, permission and badge).
     * Redesign 2026-12: this list is never edited for the IA — applyAdminInformationArchitecture()
     * only re-buckets these exact item arrays into the new groups.
     *
     * @return array<int, array{group: string, icon: string, items: array<int, array<string, mixed>>}>
     */
    protected function buildAdminNavigationGroups(): array
    {
        $groups = [
            [
                'group' => __('admin.nav.overview'),
                'icon' => 'home',
                'flat' => true,
                'items' => [
                    [
                        'label' => __('admin.nav.dashboard'),
                        'route' => 'admin.dashboard',
                        'icon' => 'home',
                        'permission' => 'dashboard.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.analytics'),
                        'route' => 'admin.analytics.index',
                        'icon' => 'chart-bar',
                        'permission' => 'analytics.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.ai_dashboard'),
                        'route' => 'admin.ai.index',
                        'icon' => 'sparkles',
                        'permission' => 'ai.view',
                        'badge' => null,
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.catalog'),
                'icon' => 'cube',
                'items' => [
                    [
                        'label' => __('admin.nav.products'),
                        'route' => 'admin.products.index',
                        'icon' => 'cube',
                        'permission' => 'products.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.product_requests'),
                        'route' => 'admin.product-requests.index',
                        'icon' => 'inbox-arrow-down',
                        'permission' => 'product_requests.view',
                        'badge' => $this->cachedBadge('pending_product_requests', fn () => $this->countPendingProductRequests(), 60),
                    ],
                    [
                        'label' => __('admin.nav.nawy_listings'),
                        'route' => 'admin.admin-listings.index',
                        'icon' => 'sparkles',
                        'permission' => 'admin_listings.view',
                        'badge' => $this->cachedBadge('out_of_stock_admin_listings', fn () => $this->countOutOfStockAdminListings(), 60),
                    ],
                    [
                        'label' => __('admin.nav.categories'),
                        'route' => 'admin.categories.index',
                        'icon' => 'rectangle-stack',
                        'permission' => 'categories.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.custom_pages'),
                        'route' => 'admin.custom-pages.index',
                        'icon' => 'document-duplicate',
                        'permission' => 'categories.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.brands'),
                        'route' => 'admin.brands.index',
                        'icon' => 'tag',
                        'permission' => 'brands.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('brand_requests.title'),
                        'route' => 'admin.brand-requests.index',
                        'icon' => 'inbox-arrow-down',
                        'permission' => 'brand_requests.view',
                        'badge' => $this->cachedBadge('pending_brand_requests', fn () => BrandRequest::query()->pending()->count(), 60),
                    ],
                    [
                        'label' => __('admin.nav.attributes'),
                        'route' => 'admin.attributes.index',
                        'icon' => 'adjustments-horizontal',
                        'permission' => 'attributes.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.warranty_plans'),
                        'route' => 'admin.warranty-plans.index',
                        'icon' => 'shield-check',
                        'permission' => 'warranty_plans.view',
                        'badge' => $this->cachedBadge('active_warranty_plans', fn () => $this->countActiveWarrantyPlans(), 300),
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.inventory_fulfillment'),
                'icon' => 'archive-box',
                'items' => [
                    [
                        'label' => __('admin.nav.flash_sales'),
                        'route' => 'admin.flash-sales.index',
                        'icon' => 'bolt',
                        'permission' => 'flash_sales.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('promotions.admin.proposals_title'),
                        'route' => 'admin.campaign-proposals.index',
                        'icon' => 'megaphone',
                        'permission' => 'campaign_proposals.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.warehouses'),
                        'route' => 'admin.warehouses.index',
                        'icon' => 'building-office-2',
                        'permission' => 'warehouses.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.inventory_transfers'),
                        'route' => 'admin.warehouses.transfers.index',
                        'icon' => 'arrows-right-left',
                        'permission' => 'warehouses.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.warehouse_shipping_surcharges'),
                        'route' => 'admin.warehouses.shipping-surcharges.index',
                        'icon' => 'currency-dollar',
                        'permission' => 'warehouses.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.fbn_inbound'),
                        'route' => 'admin.fbn.inbound.index',
                        'icon' => 'inbox-stack',
                        'permission' => 'fbn.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.fbn_marketplace'),
                        'route' => 'admin.fbn.marketplace.index',
                        'icon' => 'inbox-stack',
                        'permission' => 'fbn.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.fbn_storage_fees'),
                        'route' => 'admin.fbn.storage-fees.index',
                        'icon' => 'inbox-stack',
                        'permission' => 'fbn_storage_fees.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.fbn_inbound_fees'),
                        'route' => 'admin.fbn.inbound-fees.index',
                        'icon' => 'currency-dollar',
                        'permission' => 'fbn_inbound_fees.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('fbn_removal.admin.nav'),
                        'route' => 'admin.fbn.removals.index',
                        'icon' => 'arrow-uturn-left',
                        'permission' => 'fbn_removals.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.fbn_minimum_prices'),
                        'route' => 'admin.fbn.minimum-prices.index',
                        'icon' => 'scale',
                        'permission' => 'fbn_min_price.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.packaging_catalog'),
                        'route' => 'admin.packaging.catalog',
                        'icon' => 'cube',
                        'permission' => 'packaging.manage',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.packaging_orders'),
                        'route' => 'admin.packaging.requests',
                        'icon' => 'clipboard-document-list',
                        'permission' => 'packaging.manage',
                        'badge' => $this->cachedBadge('packaging_pending_count', fn () => $this->countPendingPackagingRequests(), 60),
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.orders_disputes'),
                'icon' => 'shopping-cart',
                'items' => [
                    [
                        'label' => __('admin.nav.orders'),
                        'route' => 'admin.orders.index',
                        'icon' => 'shopping-cart',
                        'permission' => 'orders.view',
                        'badge' => $this->cachedBadge('pending_orders', fn () => $this->countPendingOrders()),
                    ],
                    [
                        'label' => __('admin.nav.disputes'),
                        'route' => 'admin.disputes.index',
                        'icon' => 'exclamation-triangle',
                        'permission' => 'disputes.view',
                        'badge' => $this->cachedBadge('open_disputes', fn () => $this->countOpenDisputes()),
                    ],
                    [
                        'label' => __('admin.nav.returns'),
                        'route' => 'admin.returns.index',
                        'icon' => 'arrow-uturn-left',
                        'permission' => 'returns.view',
                        'badge' => $this->cachedBadge('pending_returns', fn () => $this->countPendingReturns()),
                    ],
                    [
                        'label' => __('admin.nav.warranty_claims'),
                        'route' => 'admin.warranty-claims.index',
                        'icon' => 'shield-check',
                        'permission' => 'warranty_claims.view',
                        'badge' => $this->cachedBadge('unresolved_warranty_claims', fn () => $this->countUnresolvedWarrantyClaims()),
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.users'),
                'icon' => 'users',
                'items' => [
                    [
                        'label' => __('admin.nav.customers'),
                        'route' => 'admin.customers.index',
                        'icon' => 'user-group',
                        'permission' => 'customers.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.wishlists'),
                        'route' => 'admin.wishlist.index',
                        'icon' => 'heart',
                        'permission' => 'wishlists.view',
                        'badge' => $this->cachedBadge('public_wishlist_groups', fn () => $this->countPublicWishlistGroups()),
                    ],
                    [
                        'label' => __('admin.nav.notifications'),
                        'route' => 'admin.notification-management.index',
                        'icon' => 'bell',
                        'permission' => 'notifications.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.vendors'),
                        'route' => 'admin.vendors.index',
                        'icon' => 'building-storefront',
                        'permission' => 'vendors.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.vendor_listings'),
                        'route' => 'admin.vendor-listings.index',
                        'icon' => 'list-bullet',
                        'permission' => 'vendors.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.applications'),
                        'route' => 'admin.vendor-applications.index',
                        'icon' => 'inbox-arrow-down',
                        'permission' => 'vendors.view',
                        'badge' => $this->cachedBadge('pending_vendors', fn () => $this->countPendingVendors()),
                    ],
                    [
                        'label' => __('admin.nav.vendor_change_requests'),
                        'route' => 'admin.vendor-change-requests.index',
                        'icon' => 'lock-closed',
                        'permission' => 'vendor_change_requests.view',
                        'badge' => $this->cachedBadge('pending_vendor_change_requests', fn () => $this->countPendingVendorChangeRequests()),
                    ],
                    [
                        'label' => __('admin.nav.product_certifications'),
                        'route' => 'admin.vendor-product-certifications.index',
                        'icon' => 'document-check',
                        'permission' => 'vendor_product_certifications.view',
                        'badge' => $this->cachedBadge('pending_product_certifications', fn () => $this->countPendingProductCertifications()),
                    ],
                    [
                        'label' => __('admin.nav.acquisition_commissions'),
                        'route' => 'admin.acquisition-commissions.index',
                        'icon' => 'user-plus',
                        'permission' => 'acquisition_commissions.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('product_link.nav'),
                        'route' => 'admin.product-link-commission.index',
                        'icon' => 'tag',
                        'permission' => 'product_link_commission.view',
                        'badge' => null,
                    ],
                    [
                        // M2-20: Nawy promotion links / QR for vendor stores and products.
                        'label' => __('platform_promo.nav'),
                        'route' => 'admin.platform-promo-links.index',
                        'icon' => 'megaphone',
                        'permission' => 'platform_promo_links.view',
                        'badge' => null,
                    ],
                    ...($this->hasActiveAcquisitionCommissions() ? [
                        [
                            'label' => __('admin.nav.my_acquisition_commissions'),
                            'route' => 'admin.my-acquisition-commissions.index',
                            'icon' => 'banknotes',
                            'badge' => null,
                        ],
                    ] : []),
                    [
                        'label' => __('admin.nav.admins'),
                        'route' => 'admin.admins.index',
                        'icon' => 'shield-check',
                        'permission' => 'admins.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.roles'),
                        'route' => 'admin.roles.index',
                        'icon' => 'key',
                        'permission' => 'roles.view',
                        'badge' => null,
                    ],
                ],
            ],
            [
                // M1-02: in-store purchases + loyalty (labels in lang/*/loyalty.php)
                'group' => __('loyalty.admin.nav.group'),
                'icon' => 'building-storefront',
                'items' => [
                    [
                        'label' => __('loyalty.admin.nav.stores'),
                        'route' => 'admin.stores.index',
                        'icon' => 'building-storefront',
                        'permission' => 'stores.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('loyalty.admin.nav.staff'),
                        'route' => 'admin.store-staff.index',
                        'icon' => 'user-group',
                        'permission' => 'store_staff.manage',
                        'badge' => null,
                    ],
                    [
                        'label' => __('loyalty.admin.nav.program'),
                        'route' => 'admin.loyalty.index',
                        'icon' => 'star',
                        'permission' => 'loyalty.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('loyalty.admin.nav.reports'),
                        'route' => 'admin.pos-reports.index',
                        'icon' => 'chart-bar-square',
                        'permission' => 'pos_reports.view',
                        'badge' => null,
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.marketers_group'),
                'icon' => 'user-group',
                'items' => [
                    [
                        'label' => __('admin.nav.marketers'),
                        'route' => 'admin.marketers.index',
                        'icon' => 'user-group',
                        'permission' => 'marketers.view',
                        'badge' => $this->cachedBadge('pending_marketers', fn () => $this->countPendingMarketers()),
                    ],
                    [
                        'label' => __('admin.nav.marketer_campaigns'),
                        'route' => 'admin.marketer-campaigns.index',
                        'icon' => 'user-group',
                        'permission' => 'marketer_campaigns.view',
                        'badge' => $this->cachedBadge('pending_marketer_campaigns', fn () => $this->countPendingMarketerCampaigns()),
                    ],
                    [
                        'label' => __('admin.nav.marketer_campaigns_financials'),
                        'route' => 'admin.marketer-campaigns.financials',
                        'icon' => 'banknotes',
                        'permission' => 'marketer_campaigns.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.marketer_settings'),
                        'route' => 'admin.marketer-settings.index',
                        'icon' => 'cog-6-tooth',
                        'permission' => 'marketer_commission_settings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.marketer_jobs'),
                        'route' => 'admin.marketer-jobs.index',
                        'icon' => 'briefcase',
                        'permission' => 'marketers.view',
                        'badge' => null,
                    ],
                    [
                        // M2-02: tiered rewards for marketers.
                        'label' => __('marketer_challenges.nav'),
                        'route' => 'admin.marketer-challenges.index',
                        'icon' => 'star',
                        'permission' => 'marketer_challenges.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('ad_packages.ad_packages'),
                        'route' => 'admin.marketer-ad-packages.index',
                        'icon' => 'rectangle-stack',
                        'permission' => 'marketers.view',
                        'badge' => null,
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.marketing'),
                'icon' => 'megaphone',
                'items' => [
                    [
                        'label' => __('admin.nav.marketing_fees'),
                        'route' => 'admin.marketing-fees.index',
                        'icon' => 'banknotes',
                        'permission' => 'marketer_commission_settings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.banners'),
                        'route' => 'admin.banners.index',
                        'icon' => 'photo',
                        'permission' => 'banners.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.cart_card_offers'),
                        'route' => 'admin.cart-card-offers.index',
                        'icon' => 'credit-card',
                        'permission' => 'cart_card_offers.view',
                        'badge' => $this->cachedBadge('active_cart_card_offers', fn () => $this->countActiveCartCardOffers()),
                    ],
                    [
                        'label' => __('admin.nav.cart_upsell'),
                        'route' => 'admin.cart-upsell.index',
                        'icon' => 'bolt',
                        'permission' => 'cart_upsell.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.ad_campaigns'),
                        'route' => 'admin.ad-campaigns.index',
                        'icon' => 'megaphone',
                        'permission' => 'ad_campaigns.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.nawy_ads'),
                        'route' => 'admin.ad-slots.index',
                        'icon' => 'rectangle-stack',
                        'permission' => 'ad_slots.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.paid_ad_bookings'),
                        'route' => 'admin.paid-ad-bookings.index',
                        'icon' => 'ticket',
                        'permission' => 'ad_bookings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.coupons'),
                        'route' => 'admin.coupons.index',
                        'icon' => 'ticket',
                        'permission' => 'coupons.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.coupon_participation_section.cps_title'),
                        'route' => 'admin.coupon-participation-invitations.index',
                        'icon' => 'ticket',
                        'permission' => 'coupons.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.vouchers'),
                        'route' => 'admin.vouchers.index',
                        'icon' => 'credit-card',
                        'permission' => 'vouchers.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.gift_cards'),
                        'route' => 'admin.gift-cards.index',
                        'icon' => 'gift',
                        'permission' => 'gift_cards.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.newsletter'),
                        'route' => 'admin.newsletter.index',
                        'icon' => 'envelope',
                        'permission' => 'newsletter.view',
                        'badge' => null,
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.classifieds'),
                'icon' => 'home-modern',
                'items' => [
                    [
                        'label' => __('admin.nav.categories'),
                        'route' => 'admin.classifieds.categories.index',
                        'icon' => 'rectangle-stack',
                        'permission' => 'classifieds.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.listings'),
                        'route' => 'admin.classifieds.listings.index',
                        'icon' => 'list-bullet',
                        'permission' => 'classifieds.view',
                        'badge' => $this->cachedBadge('pending_classifieds', fn () => $this->countPendingClassifieds()),
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.contracts'),
                'icon' => 'document-text',
                'items' => [
                    [
                        'label' => __('admin.nav.contract_templates'),
                        'route' => 'admin.contracts.templates.index',
                        'icon' => 'document-text',
                        'permission' => 'contracts.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.customer_contracts'),
                        'route' => 'admin.contracts.customer.index',
                        'icon' => 'clipboard-document-list',
                        'permission' => 'contracts.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.contract_signatures'),
                        'route' => 'admin.contracts.signatures.index',
                        'icon' => 'pencil-square',
                        'permission' => 'vendors.view',
                        'badge' => $this->contractSignaturesBadge(),
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.travel'),
                'icon' => 'globe-alt',
                'items' => [
                    [
                        'label' => __('admin.nav.agencies'),
                        'route' => 'admin.travel.agencies.index',
                        'icon' => 'building-office',
                        'permission' => 'travel.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.packages'),
                        'route' => 'admin.travel.packages.index',
                        'icon' => 'briefcase',
                        'permission' => 'travel.view',
                        'badge' => $this->cachedBadge('pending_travel_packages', fn () => $this->countPendingTravelPackages()),
                    ],
                    [
                        'label' => __('admin.nav.bookings'),
                        'route' => 'admin.travel.bookings.index',
                        'icon' => 'ticket',
                        'permission' => 'travel.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.countries'),
                        'route' => 'admin.travel.countries.index',
                        'icon' => 'flag',
                        'permission' => 'travel.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.cities'),
                        'route' => 'admin.travel.cities.index',
                        'icon' => 'map-pin',
                        'permission' => 'travel.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.inclusions'),
                        'route' => 'admin.travel.inclusions.index',
                        'icon' => 'check-badge',
                        'permission' => 'travel.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.travel_categories'),
                        'route' => 'admin.travel.categories.index',
                        'icon' => 'tag',
                        'permission' => 'travel.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.travel_inquiries'),
                        'route' => 'admin.travel.inquiries.index',
                        'icon' => 'chat-bubble-left-right',
                        'permission' => 'travel.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.bookable_units'),
                        'route' => 'admin.travel.bookable-units.index',
                        'icon' => 'home-modern',
                        'permission' => 'travel.view',
                        'badge' => $this->cachedBadge('draft_bookable_units', fn () => $this->countDraftBookableUnits()),
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.delivery'),
                'icon' => 'truck',
                'items' => [
                    [
                        'label' => __('admin.nav.delivery_agents'),
                        'route' => 'admin.delivery.agents.index',
                        'icon' => 'user-group',
                        'permission' => 'delivery.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.delivery_zones'),
                        'route' => 'admin.delivery.zones.index',
                        'icon' => 'map-pin',
                        'permission' => 'delivery.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.delivery_assignments'),
                        'route' => 'admin.delivery.assignments.index',
                        'icon' => 'arrows-right-left',
                        'permission' => 'delivery.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.carrier_claims'),
                        'route' => 'admin.carrier-claims.index',
                        'icon' => 'exclamation-triangle',
                        'permission' => 'carrier-claims.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.carrier_scorecard'),
                        'route' => 'admin.carrier-scorecard.index',
                        'icon' => 'chart-bar',
                        'permission' => 'payouts.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.shipping_companies'),
                        'route' => 'admin.shipping-companies.index',
                        'icon' => 'building-office',
                        'permission' => 'shipping_companies.view',
                        'badge' => null,
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.finance'),
                'icon' => 'banknotes',
                'items' => [
                    [
                        'label' => __('admin.nav.payouts'),
                        'route' => 'admin.payouts.index',
                        'icon' => 'banknotes',
                        'permission' => 'payouts.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.delivery_payouts'),
                        'route' => 'admin.delivery.payouts.index',
                        'icon' => 'banknotes',
                        'permission' => 'delivery.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.transactions'),
                        'route' => 'admin.transactions.index',
                        'icon' => 'arrow-trending-up',
                        'permission' => 'transactions.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.ledger'),
                        'route' => 'admin.ledger.index',
                        'icon' => 'book-open',
                        'permission' => 'ledger.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.cod_settlements'),
                        'route' => 'admin.delivery.cod-settlements.index',
                        'icon' => 'banknotes',
                        'permission' => 'delivery.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.financial_reports'),
                        'route' => 'admin.reports.financial.index',
                        'icon' => 'chart-bar-square',
                        'permission' => 'analytics.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.warranty_purchases'),
                        'route' => 'admin.warranty-purchases.index',
                        'icon' => 'shield-check',
                        'permission' => 'warranty_plans.view',
                        'badge' => $this->cachedBadge('pending_warranty_purchases', fn () => $this->countPendingWarrantyPurchases(), 300),
                    ],
                    [
                        'label' => __('admin.nav.wallets'),
                        'route' => 'admin.wallets.index',
                        'icon' => 'banknotes',
                        'permission' => 'wallets.view',
                        'badge' => null,
                    ],
                    [
                        // Client retest R11: admins look for commissions under Finance; same page as Vendors → Product link / QR commission.
                        'label' => __('product_link.nav'),
                        'route' => 'admin.product-link-commission.index',
                        'icon' => 'percent-badge',
                        'permission' => 'product_link_commission.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.subscriptions'),
                        'route' => 'admin.subscriptions.index',
                        'icon' => 'banknotes',
                        'permission' => 'subscriptions.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.subscription_plans'),
                        'route' => 'admin.subscriptions.plans.index',
                        'icon' => 'rectangle-stack',
                        'permission' => 'subscriptions.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.subscription_invoices'),
                        'route' => 'admin.subscriptions.invoices.index',
                        'icon' => 'document-text',
                        'permission' => 'subscriptions.view',
                        'badge' => null,
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.content'),
                'icon' => 'document-text',
                'items' => [
                    [
                        'label' => __('admin.nav.pages'),
                        'route' => 'admin.page-builder.index',
                        'icon' => 'document-text',
                        'permission' => 'pages.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.app_contexts'),
                        'route' => 'admin.app-contexts.index',
                        'icon' => 'squares-2x2',
                        'permission' => 'app_contexts.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.reviews'),
                        'route' => 'admin.reviews.index',
                        'icon' => 'star',
                        'permission' => 'reviews.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.blog_categories'),
                        'route' => 'admin.blog.categories.index',
                        'icon' => 'rectangle-stack',
                        'permission' => 'blog.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.blog'),
                        'route' => 'admin.blog.posts.index',
                        'icon' => 'pencil-square',
                        'permission' => 'blog.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.adsupport_collections'),
                        'route' => 'admin.adsupport.collections.index',
                        'icon' => 'rectangle-stack',
                        'permission' => 'adsupport.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.adsupport_articles'),
                        'route' => 'admin.adsupport.articles.index',
                        'icon' => 'information-circle',
                        'permission' => 'adsupport.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.faqs'),
                        'route' => 'admin.faqs.index',
                        'icon' => 'information-circle',
                        'permission' => 'faqs.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.static_pages'),
                        'route' => 'admin.static-pages.index',
                        'icon' => 'document-duplicate',
                        'permission' => 'static_pages.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.portal_content'),
                        'route' => 'admin.portal-content.index',
                        'icon' => 'document-text',
                        'permission' => 'portal_content.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.portal_analytics'),
                        'route' => 'admin.portal-analytics.index',
                        'icon' => 'chart-bar',
                        'permission' => 'portal_analytics.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.footer_settings'),
                        'route' => 'admin.footer-settings.index',
                        'icon' => 'view-columns',
                        'permission' => 'footer_settings.manage',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.live_streams'),
                        'route' => 'admin.live-streams.index',
                        'icon' => 'video-camera',
                        'permission' => 'live_streams.view',
                        'badge' => null,
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.system'),
                'icon' => 'cog-6-tooth',
                'items' => [
                    [
                        'label' => __('admin.nav.countries'),
                        'route' => 'admin.countries.index',
                        'icon' => 'globe-alt',
                        'permission' => 'countries.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.cities'),
                        'route' => 'admin.cities.index',
                        'icon' => 'map-pin',
                        'permission' => 'cities.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.currencies'),
                        'route' => 'admin.currencies.index',
                        'icon' => 'currency-dollar',
                        'permission' => 'currencies.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.shipping_zones'),
                        'route' => 'admin.shipping-zones.index',
                        'icon' => 'truck',
                        'permission' => 'settings.view',
                        'badge' => null,
                    ],
                    [
                        // Client retest R10: distance pricing is a per-zone tab on Shipping zones; give it its own entry.
                        'label' => __('admin.nav.distance_pricing'),
                        'route' => 'admin.shipping-zones.index',
                        'route_params' => ['tab' => 'distance'],
                        'icon' => 'globe-alt',
                        'permission' => 'settings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.shipping_methods'),
                        'route' => 'admin.shipping-methods.index',
                        'icon' => 'cube',
                        'permission' => 'settings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.shipping_settings'),
                        'route' => 'admin.shipping-settings.index',
                        'icon' => 'cog-6-tooth',
                        'permission' => 'settings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.document_types'),
                        'route' => 'admin.vendor-document-types.index',
                        'icon' => 'document-check',
                        'permission' => 'settings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.payment_gateways'),
                        'route' => 'admin.payment-gateways.index',
                        'icon' => 'credit-card',
                        'permission' => 'settings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.shipping_weight_slabs'),
                        'route' => 'admin.shipping.weight-slabs.index',
                        'icon' => 'truck',
                        'permission' => 'settings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.shipping_subsidies'),
                        'route' => 'admin.shipping-subsidies.index',
                        'icon' => 'truck',
                        'permission' => 'settings.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.vendor_zone_alerts'),
                        'route' => 'admin.shipping-subsidies.alerts.index',
                        'icon' => 'exclamation-triangle',
                        'permission' => 'settings.view',
                        'badge' => $this->cachedBadge('pending_zone_alerts', fn () => VendorExceptionalZoneAlert::where('status', 'pending')->count()),
                    ],
                    // [
                    //     'label' => __('admin.nav.settings'),
                    //     'route' => 'admin.settings.index',
                    //     'icon' => 'cog-6-tooth',
                    //     'permission' => 'settings.view',
                    //     'badge' => null,
                    // ],
                    [
                        'label' => __('admin.nav.activity_log'),
                        'route' => 'admin.activity-log.index',
                        'icon' => 'clipboard-document-list',
                        'permission' => 'activity-log.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.trash'),
                        'route' => 'admin.trash.index',
                        'icon' => 'trash',
                        'permission' => 'trash.view',
                        'badge' => $this->cachedBadge('trash_open_entries', fn () => TrashEntry::open()->count()),
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.support_group'),
                'icon' => 'information-circle',
                'items' => [
                    [
                        'label' => __('admin.nav.support_tickets'),
                        'route' => 'admin.support-tickets.index',
                        'icon' => 'chat-bubble-left-right',
                        'permission' => 'support.view',
                        'badge' => $this->cachedBadge('open_tickets', fn () => $this->countOpenTickets()),
                    ],
                    [
                        'label' => __('admin.nav.helpcenter_categories'),
                        'route' => 'admin.helpcenter.categories.index',
                        'icon' => 'rectangle-stack',
                        'permission' => 'help_center.view',
                        'badge' => null,
                    ],
                    [
                        'label' => __('admin.nav.helpcenter_articles'),
                        'route' => 'admin.helpcenter.articles.index',
                        'icon' => 'information-circle',
                        'permission' => 'help_center.view',
                        'badge' => null,
                    ],
                ],
            ],
            [
                'group' => __('admin.nav.documentation'),
                'icon' => 'book-open',
                'items' => [
                    ['label' => __('admin.nav.docs_overview'), 'route' => 'admin.docs.index', 'icon' => 'book-open', 'permission' => null, 'badge' => null],

                    ['label' => __('admin.nav.docs_panel_admin'), 'route' => 'admin.docs.panels.admin', 'icon' => 'shield-check', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_panel_partner'), 'route' => 'admin.docs.panels.partner', 'icon' => 'building-storefront', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_panel_travel'), 'route' => 'admin.docs.panels.travel', 'icon' => 'globe-alt', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_panel_delivery'), 'route' => 'admin.docs.panels.delivery', 'icon' => 'truck', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_panel_carrier'), 'route' => 'admin.docs.panels.carrier', 'icon' => 'truck', 'permission' => null, 'badge' => null],

                    ['label' => __('admin.nav.docs_order_lifecycle'), 'route' => 'admin.docs.features.order-lifecycle', 'icon' => 'shopping-cart', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_shipping'), 'route' => 'admin.docs.features.shipping', 'icon' => 'truck', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_warehouses'), 'route' => 'admin.docs.features.warehouses', 'icon' => 'building-office-2', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_payments'), 'route' => 'admin.docs.features.payments', 'icon' => 'credit-card', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_finance'), 'route' => 'admin.docs.features.finance', 'icon' => 'banknotes', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_subsidy'), 'route' => 'admin.docs.features.subsidy', 'icon' => 'truck', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_page_builder'), 'route' => 'admin.docs.features.page-builder', 'icon' => 'document-text', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_banners'), 'route' => 'admin.docs.features.banners', 'icon' => 'photo', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_ad_campaigns'), 'route' => 'admin.docs.features.ad-campaigns', 'icon' => 'megaphone', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_vendor_campaigns'), 'route' => 'admin.docs.features.vendor-campaigns', 'icon' => 'rectangle-group', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_flash_sales'), 'route' => 'admin.docs.features.flash-sales', 'icon' => 'bolt', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_packaging'), 'route' => 'admin.docs.features.packaging', 'icon' => 'cube', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_warranties'), 'route' => 'admin.docs.features.warranties', 'icon' => 'shield-check', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_classifieds'), 'route' => 'admin.docs.features.classifieds', 'icon' => 'home-modern', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_travel'), 'route' => 'admin.docs.features.travel', 'icon' => 'briefcase', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_roles'), 'route' => 'admin.docs.features.roles', 'icon' => 'key', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_content_pages'), 'route' => 'admin.docs.features.content-pages', 'icon' => 'document-text', 'permission' => null, 'badge' => null],
                    ['label' => __('admin.nav.docs_system_pages'), 'route' => 'admin.docs.features.system-pages', 'icon' => 'cog-6-tooth', 'permission' => null, 'badge' => null],
                ],
            ],
        ];

        return $groups;
    }

    /**
     * Admin navigation where every group and item carries a `search` string with
     * its label in both panel languages plus its route name, for the sidebar
     * search box (an Arabic panel still finds "Products" and vice versa).
     *
     * @return array<int, array<string, mixed>>
     */
    public function adminNavigationWithSearchTerms(): array
    {
        $groups = $this->adminNavigation();
        $currentLocale = app()->getLocale();

        app()->setLocale($currentLocale === 'ar' ? 'en' : 'ar');
        try {
            $otherLocaleGroups = $this->adminNavigation();
        } finally {
            app()->setLocale($currentLocale);
        }

        $otherGroupLabels = [];
        $otherItemLabels = [];
        foreach ($otherLocaleGroups as $group) {
            $otherGroupLabels[$group['icon'].'|'.($group['items'][0]['route'] ?? '')] = $group['group'];
            foreach ($group['items'] as $item) {
                $otherItemLabels[$this->navigationItemKey($item)] = $item['label'];
            }
        }

        foreach ($groups as &$group) {
            $group['search'] = implode(' ', array_filter([
                $group['group'],
                $otherGroupLabels[$group['icon'].'|'.($group['items'][0]['route'] ?? '')] ?? null,
            ]));

            foreach ($group['items'] as &$item) {
                $item['search'] = implode(' ', array_filter([
                    $item['label'],
                    $otherItemLabels[$this->navigationItemKey($item)] ?? null,
                    str_replace(['admin.', '.index', '.', '-', '_'], ['', '', ' ', ' ', ' '], $item['route']),
                ]));
            }
            unset($item);
        }
        unset($group);

        return $groups;
    }

    /**
     * Redesign 2026-12 information architecture (docs/design-refactor/02-information-architecture.md).
     *
     * Presentation only: moves the unchanged item arrays from buildAdminNavigationGroups() into
     * role-oriented groups. Labels, routes, route params, permissions and badges are untouched; an
     * item whose route is not mapped stays in a group under its original name, so nothing can
     * disappear. A few pages that had no menu path get an entry guarded by the same permission
     * as their route middleware (same users, one more way in).
     *
     * @param  array<int, array<string, mixed>>  $groups
     * @return array<int, array<string, mixed>>
     */
    protected function applyAdminInformationArchitecture(array $groups): array
    {
        $layout = [
            'overview' => ['label' => __('admin.nav.overview'), 'icon' => 'home', 'flat' => true, 'routes' => [
                'admin.dashboard', 'admin.analytics.index', 'admin.ai.index', 'admin.hubs.reports', 'admin.hubs.people',
            ]],
            'orders' => ['label' => __('admin.nav.ia_orders'), 'icon' => 'shopping-cart', 'routes' => [
                'admin.orders.index', 'admin.returns.index', 'admin.disputes.index', 'admin.warranty-claims.index',
                'admin.transactions.refunds.index', 'admin.packaging.requests',
            ]],
            'catalog' => ['label' => __('admin.nav.ia_catalog'), 'icon' => 'cube', 'routes' => [
                'admin.products.index', 'admin.product-requests.index', 'admin.admin-listings.index', 'admin.categories.index',
                'admin.brands.index', 'admin.brand-requests.index', 'admin.attributes.index', 'admin.custom-pages.index', 'admin.bestsellers.index', 'admin.fbt.index',
                'admin.warranty-plans.index',
            ]],
            'vendors' => ['label' => __('admin.nav.ia_vendors'), 'icon' => 'building-storefront', 'routes' => [
                'admin.vendors.index', 'admin.vendor-applications.index', 'admin.vendor-listings.index', 'admin.vendor-change-requests.index',
                'admin.vendor-product-certifications.index', 'admin.contracts.templates.index', 'admin.contracts.signatures.index',
                'admin.acquisition-commissions.index', 'admin.my-acquisition-commissions.index',
            ]],
            'fulfillment' => ['label' => __('admin.nav.ia_fulfillment'), 'icon' => 'rectangle-stack', 'routes' => [
                'admin.warehouses.index', 'admin.warehouses.transfers.index', 'admin.warehouses.shipping-surcharges.index',
                'admin.fbn.inbound.index', 'admin.fbn.marketplace.index', 'admin.fbn.storage-fees.index', 'admin.fbn.inbound-fees.index',
                'admin.fbn.removals.index', 'admin.fbn.minimum-prices.index', 'admin.packaging.catalog',
            ]],
            'delivery' => ['label' => __('admin.nav.ia_delivery'), 'icon' => 'truck', 'routes' => [
                'admin.delivery.assignments.index', 'admin.delivery.agents.index', 'admin.delivery.zones.index', 'admin.shipping-companies.index',
                'admin.carrier-claims.index', 'admin.carrier-scorecard.index', 'admin.shipping-zones.index', 'admin.shipping-methods.index',
                'admin.shipping-settings.index', 'admin.shipping.weight-slabs.index', 'admin.international-shipping-rates.index',
                'admin.shipping-subsidies.index', 'admin.shipping-subsidies.alerts.index',
            ]],
            'finance' => ['label' => __('admin.nav.ia_finance'), 'icon' => 'banknotes', 'routes' => [
                'admin.hubs.finance', 'admin.payouts.index', 'admin.delivery.payouts.index', 'admin.transactions.index', 'admin.ledger.index',
                'admin.reports.financial.index', 'admin.wallets.index', 'admin.wallets.withdrawals', 'admin.delivery.cod-settlements.index',
                'admin.wallets.cod-settlements', 'admin.warranty-purchases.index', 'admin.product-link-commission.index', 'admin.subscriptions.index',
                'admin.subscriptions.plans.index', 'admin.subscriptions.invoices.index',
            ]],
            'customers' => ['label' => __('admin.nav.ia_customers'), 'icon' => 'users', 'routes' => [
                'admin.customers.index', 'admin.support-tickets.index', 'admin.reviews.index', 'admin.wishlist.index',
                'admin.notification-management.index', 'admin.newsletter.index',
            ]],
            'marketing' => ['label' => __('admin.nav.ia_marketing'), 'icon' => 'megaphone', 'routes' => [
                'admin.flash-sales.index', 'admin.campaign-proposals.index', 'admin.coupons.index', 'admin.coupon-participation-invitations.index',
                'admin.vouchers.index', 'admin.gift-cards.index', 'admin.cart-card-offers.index', 'admin.cart-upsell.index',
                'admin.banners.index', 'admin.banners.placements', 'admin.ad-campaigns.index', 'admin.ad-slots.index',
                'admin.paid-ad-bookings.index', 'admin.marketing-fees.index', 'admin.platform-promo-links.index',
            ]],
            'marketers' => ['label' => __('admin.nav.ia_marketers'), 'icon' => 'user-group', 'routes' => [
                'admin.marketers.index', 'admin.marketer-campaigns.index', 'admin.marketer-campaigns.financials',
                'admin.marketer-challenges.index', 'admin.marketer-jobs.index', 'admin.marketer-ad-packages.index',
                'admin.product-link-commission.index', 'admin.marketer-settings.index',
            ]],
            'loyalty' => ['label' => null, 'routes' => [
                'admin.stores.index', 'admin.store-staff.index', 'admin.loyalty.index', 'admin.pos-reports.index',
            ]],
            'classifieds' => ['label' => null, 'routes' => [
                'admin.classifieds.listings.index', 'admin.classifieds.categories.index', 'admin.contracts.customer.index',
            ]],
            'travel' => ['label' => null, 'routes' => [
                'admin.travel.packages.index', 'admin.travel.bookings.index', 'admin.travel.inquiries.index', 'admin.travel.agencies.index',
                'admin.travel.change-requests.index', 'admin.travel.bookable-units.index', 'admin.travel.categories.index',
                'admin.travel.countries.index', 'admin.travel.cities.index', 'admin.travel.inclusions.index',
            ]],
            'content' => ['label' => __('admin.nav.ia_content'), 'icon' => 'paint-brush', 'routes' => [
                'admin.page-builder.index', 'admin.app-contexts.index', 'admin.static-pages.index', 'admin.blog.posts.index',
                'admin.blog.categories.index', 'admin.faqs.index', 'admin.footer-settings.index', 'admin.live-streams.index',
                'admin.helpcenter.articles.index', 'admin.helpcenter.categories.index', 'admin.adsupport.articles.index',
                'admin.adsupport.collections.index', 'admin.portal-content.index', 'admin.portal-analytics.index',
            ]],
            'platform' => ['label' => __('admin.nav.ia_platform'), 'icon' => 'cog-6-tooth', 'routes' => [
                'admin.countries.index', 'admin.cities.index', 'admin.currencies.index', 'admin.currency-exchange-rates.index',
                'admin.payment-gateways.index', 'admin.vendor-document-types.index', 'admin.admins.index', 'admin.roles.index',
                'admin.activity-log.index', 'admin.trash.index',
            ]],
        ];

        $newEntryPoints = $this->adminNewEntryPoints();

        $originalByRoute = [];
        foreach ($groups as $groupIndex => $group) {
            foreach ($group['items'] as $item) {
                $originalByRoute[$item['route']][] = ['item' => $item, 'group' => $groupIndex];
            }
        }
        foreach ($newEntryPoints as $item) {
            if (! isset($originalByRoute[$item['route']]) && Route::has($item['route'])) {
                $originalByRoute[$item['route']][] = ['item' => $item, 'group' => null];
            }
        }

        $placed = [];
        $placedKeys = [];
        $result = [];
        foreach ($layout as $key => $definition) {
            $items = [];
            $sourceGroup = null;
            foreach ($definition['routes'] as $route) {
                foreach ($originalByRoute[$route] ?? [] as $index => $entry) {
                    $marker = $route.'#'.$index;
                    $itemKey = $this->navigationItemKey($entry['item']);
                    if (isset($placed[$marker])) {
                        continue;
                    }
                    // Phase 2 (owner-approved): an exact duplicate (same route + params + permission, e.g.
                    // Product link / QR commission) is shown once, in the first group that lists it.
                    // Same permission, so every viewer still has the destination exactly once.
                    $placed[$marker] = true;
                    if (isset($placedKeys[$itemKey])) {
                        continue;
                    }
                    $placedKeys[$itemKey] = true;
                    $items[] = $entry['item'];
                    $sourceGroup ??= $entry['group'];
                }
            }
            if ($items === []) {
                continue;
            }
            $original = $sourceGroup !== null ? $groups[$sourceGroup] : [];
            $group = [
                'group' => $definition['label'] ?? ($original['group'] ?? ''),
                'icon' => $definition['icon'] ?? ($original['icon'] ?? 'squares-2x2'),
                'items' => $items,
            ];
            if (! empty($definition['flat'])) {
                $group['flat'] = true;
            }
            $result[$key] = $group;
        }

        // Safety net: anything not mapped above (including every Documentation item) stays in a
        // group with its original name, so no destination is lost.
        foreach ($groups as $groupIndex => $group) {
            $leftovers = [];
            foreach ($group['items'] as $item) {
                $entries = $originalByRoute[$item['route']];
                foreach ($entries as $index => $entry) {
                    if ($entry['group'] === $groupIndex && $entry['item'] === $item && ! isset($placed[$item['route'].'#'.$index])) {
                        $placed[$item['route'].'#'.$index] = true;
                        $leftovers[] = $item;
                        break;
                    }
                }
            }
            if ($leftovers === []) {
                continue;
            }
            $target = $this->leftoverTargetGroup($result, $group);
            if ($target !== null) {
                $result[$target]['items'] = array_merge($result[$target]['items'], $leftovers);
            } else {
                $result['original_'.$groupIndex] = array_merge($group, ['items' => $leftovers]);
            }
        }

        return array_values($result);
    }

    /**
     * Menu entries that are not in the original definition: pages that already existed but had no
     * menu path (Phase 1, audit A §2.4) and the Phase 2 hubs. Permission = the route's own
     * admin.permission middleware, so visibility equals access.
     *
     * @return list<array<string, mixed>>
     */
    private function adminNewEntryPoints(): array
    {
        return [
            ['label' => __('admin_hubs.finance.nav'), 'route' => 'admin.hubs.finance', 'icon' => 'squares-2x2', 'permission' => self::ADMIN_HUB_PERMISSIONS['finance'], 'badge' => null],
            ['label' => __('admin_hubs.people.nav'), 'route' => 'admin.hubs.people', 'icon' => 'user-group', 'permission' => self::ADMIN_HUB_PERMISSIONS['people'], 'badge' => null],
            ['label' => __('admin_hubs.reports.nav'), 'route' => 'admin.hubs.reports', 'icon' => 'chart-bar-square', 'permission' => self::ADMIN_HUB_PERMISSIONS['reports'], 'badge' => null],

            ['label' => __('admin.nav.ia_bestsellers'), 'route' => 'admin.bestsellers.index', 'icon' => 'star', 'permission' => 'products.view', 'badge' => null],
            ['label' => __('admin.nav.ia_fbt'), 'route' => 'admin.fbt.index', 'icon' => 'squares-plus', 'permission' => 'products.view', 'badge' => null],
            ['label' => __('admin.nav.ia_refunds'), 'route' => 'admin.transactions.refunds.index', 'icon' => 'arrow-uturn-left', 'permission' => 'transactions.view', 'badge' => null],
            ['label' => __('admin.nav.ia_withdrawals'), 'route' => 'admin.wallets.withdrawals', 'icon' => 'wallet', 'permission' => 'wallets.view', 'badge' => null],
            ['label' => __('admin.nav.ia_wallet_cod_settlements'), 'route' => 'admin.wallets.cod-settlements', 'icon' => 'scale', 'permission' => 'wallets.view', 'badge' => null],
            ['label' => __('admin.nav.ia_banner_placements'), 'route' => 'admin.banners.placements', 'icon' => 'view-columns', 'permission' => 'banners.view', 'badge' => null],
            ['label' => __('admin.nav.ia_international_shipping_rates'), 'route' => 'admin.international-shipping-rates.index', 'icon' => 'globe-alt', 'permission' => 'settings.view', 'badge' => null],
            ['label' => __('admin.nav.ia_exchange_rates'), 'route' => 'admin.currency-exchange-rates.index', 'icon' => 'arrow-path', 'permission' => 'settings.view', 'badge' => null],
            ['label' => __('admin.nav.ia_travel_change_requests'), 'route' => 'admin.travel.change-requests.index', 'icon' => 'pencil-square', 'permission' => 'travel_agency_change_requests.view', 'badge' => null],
        ];
    }

    /**
     * Group key in the new layout that already carries the same label/icon as an original group,
     * so leftovers from e.g. "Platform Settings" land beside their siblings instead of a duplicate group.
     *
     * @param  array<string, array<string, mixed>>  $result
     * @param  array<string, mixed>  $originalGroup
     */
    private function leftoverTargetGroup(array $result, array $originalGroup): ?string
    {
        foreach ($result as $key => $group) {
            if (($group['group'] ?? null) === ($originalGroup['group'] ?? null)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function navigationItemKey(array $item): string
    {
        return $item['route'].'|'.json_encode($item['route_params'] ?? []);
    }

    /**
     * Filter navigation groups + items by user permissions.
     */
    protected function filterByPermissions(array $groups): array
    {
        $user = Auth::guard('admin')->user();

        $filtered = [];
        foreach ($groups as $group) {
            $items = array_values(array_filter($group['items'], function ($item) use ($user) {
                if (empty($item['permission'])) {
                    return true;
                }
                if (! $user) {
                    return false;
                }

                // "a|b" = any-of, the same syntax and check as the admin.permission route middleware
                // (CheckAdminPermission::handle → canAny). A single name behaves exactly as can().
                return method_exists($user, 'canAny') ? $user->canAny(explode('|', $item['permission'])) : false;
            }));

            if (! empty($items)) {
                $group['items'] = $items;
                $filtered[] = $group;
            }
        }

        return $filtered;
    }

    /**
     * Whether the signed-in admin passes every admin.permission middleware on a named route, i.e.
     * whether opening the link would be allowed (same canAny() check as CheckAdminPermission).
     */
    public function adminCanOpenRoute(string $routeName): bool
    {
        $user = Auth::guard('admin')->user();

        return $user !== null && $this->passesRoutePermissions(
            $routeName,
            ['admin.permission', CheckAdminPermission::class],
            fn (string $permissions): bool => $user->canAny(explode('|', $permissions)),
        );
    }

    /**
     * Whether the signed-in vendor staff member passes every vendor.can middleware on a named partner
     * route (same can() check as VendorPermissionMiddleware). Vendor-type and agreement middleware
     * are not evaluated here: the partner sidebar already mirrors the vendor type with its own flags.
     */
    public function vendorCanOpenRoute(string $routeName): bool
    {
        $vendorAdmin = Auth::guard('vendor')->user();

        return $vendorAdmin !== null && $this->passesRoutePermissions(
            $routeName,
            ['vendor.can', VendorPermissionMiddleware::class],
            fn (string $permission): bool => $vendorAdmin->can($permission),
        );
    }

    /**
     * Hub sections for the admin hub pages: each section lists the existing menu items (same label,
     * icon, route, params) whose route the viewer may open. Empty sections are dropped.
     *
     * @return list<array{key: string, items: list<array<string, mixed>>}>
     */
    public function adminHubSections(string $hub): array
    {
        $itemsByRoute = [];
        foreach (array_merge($this->buildAdminNavigationGroups(), [['items' => $this->adminNewEntryPoints()]]) as $group) {
            foreach ($group['items'] as $item) {
                if (empty($item['route_params'])) {
                    $itemsByRoute[$item['route']] ??= $item;
                }
            }
        }

        $sections = [];
        foreach (self::ADMIN_HUB_SECTIONS[$hub] ?? [] as $key => $routes) {
            $items = [];
            foreach ($routes as $route) {
                if (isset($itemsByRoute[$route]) && Route::has($route) && $this->adminCanOpenRoute($route)) {
                    $items[] = $itemsByRoute[$route];
                }
            }
            if ($items !== []) {
                $sections[] = ['key' => $key, 'items' => $items];
            }
        }

        return $sections;
    }

    /**
     * @param  list<string>  $middlewareNames  alias and class name of the permission middleware
     * @param  \Closure(string): bool  $check
     */
    private function passesRoutePermissions(string $routeName, array $middlewareNames, \Closure $check): bool
    {
        $route = Route::getRoutes()->getByName($routeName);
        if ($route === null) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware) || ! str_contains($middleware, ':')) {
                continue;
            }
            [$name, $parameter] = explode(':', $middleware, 2);
            if (in_array($name, $middlewareNames, true) && ! $check($parameter)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Detect if the current route matches a route pattern.
     */
    public static function isActive(string $routeName): bool
    {
        // Treat "admin.products.index" as a leaf and "admin.products.*" as a section.
        if (str_ends_with($routeName, '.*')) {
            return request()->routeIs($routeName);
        }

        return request()->routeIs($routeName) || request()->routeIs(rtrim($routeName, '.index').'.*');
    }

    /**
     * Whether a sidebar item is the current page. Two items may share a route and differ only by query
     * parameters (Shipping zones vs Distance-based pricing = shipping-zones?tab=distance): an item with
     * `route_params` is active only when the request carries those values, and an item without them steps
     * aside when a sibling on the same route matches the request more specifically.
     *
     * @param  array<string, mixed>  $item
     * @param  array<int, array<string, mixed>>  $siblings  the other items rendered in the same group
     */
    public static function isItemActive(array $item, array $siblings = []): bool
    {
        if (! self::isActive($item['route'])) {
            return false;
        }

        $params = $item['route_params'] ?? [];

        if ($params !== []) {
            return self::requestMatchesParams($params);
        }

        foreach ($siblings as $sibling) {
            if ($sibling !== $item
                && ($sibling['route'] ?? null) === $item['route']
                && ! empty($sibling['route_params'])
                && self::requestMatchesParams($sibling['route_params'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private static function requestMatchesParams(array $params): bool
    {
        foreach ($params as $key => $value) {
            $actual = request()->query($key) ?? request()->route($key);

            if (! is_scalar($actual) || (string) $actual !== (string) $value) {
                return false;
            }
        }

        return true;
    }

    /**
     * Detect if any item in a group is active.
     */
    public static function isGroupActive(array $group): bool
    {
        foreach ($group['items'] as $item) {
            if (self::isActive($item['route'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cache a badge count value for 60 seconds.
     */
    protected function cachedBadge(string $key, \Closure $resolver, ?int $ttl = null): ?int
    {
        $count = Cache::remember("nav.badge.{$key}", $ttl ?? self::BADGE_CACHE_TTL, $resolver);

        return $count > 0 ? (int) $count : null;
    }

    /**
     * Contracts signed by vendors since this admin last opened the signatures page. Automatic acceptances
     * (continued use after a notice period) are not counted, so a notice version cannot flood the badge.
     */
    protected function contractSignaturesBadge(): ?int
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin) {
            return null;
        }

        return $this->cachedBadge(self::contractSignaturesBadgeKey($admin->id), function () use ($admin) {
            try {
                return VendorContract::query()
                    ->where('acceptance_method', '!=', 'implicit')
                    ->where('signed_at', '>', $admin->contracts_seen_at ?? $admin->created_at)
                    ->count();
            } catch (\Throwable) {
                return 0;
            }
        });
    }

    public static function contractSignaturesBadgeKey(string|int $adminId): string
    {
        return "contract_signatures.{$adminId}";
    }

    protected function countOutOfStockAdminListings(): int
    {
        try {
            return (int) AdminListing::query()
                ->where('status', AdminListingStatus::OutOfStock)
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countActiveWarrantyPlans(): int
    {
        if (! class_exists(WarrantyPlan::class)) {
            return 0;
        }
        try {
            return (int) WarrantyPlan::query()->where('is_active', true)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingWarrantyPurchases(): int
    {
        if (! class_exists(WarrantyPurchase::class)) {
            return 0;
        }
        try {
            return (int) WarrantyPurchase::query()->where('status', 'pending')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingPackagingRequests(): int
    {
        if (! class_exists(PackagingSupplyRequest::class)) {
            return 0;
        }
        try {
            return (int) PackagingSupplyRequest::query()->where('status', 'pending')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingOrders(): int
    {
        if (! class_exists(Order::class)) {
            return 0;
        }
        try {
            return (int) Order::query()->where('status', 'pending')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countOpenDisputes(): int
    {
        if (! class_exists(Dispute::class)) {
            return 0;
        }
        try {
            return (int) Dispute::query()->where('status', DisputeStatus::Open->value)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingReturns(): int
    {
        if (! class_exists(ReturnRequest::class)) {
            return 0;
        }
        try {
            return (int) ReturnRequest::query()
                ->where('status', ReturnRequestStatus::Requested->value)
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countUnresolvedWarrantyClaims(): int
    {
        if (! class_exists(WarrantyClaim::class)) {
            return 0;
        }
        try {
            return (int) WarrantyClaim::query()
                ->whereNotIn('status', [WarrantyClaim::STATUS_RESOLVED, WarrantyClaim::STATUS_REJECTED])
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function hasActiveAcquisitionCommissions(): bool
    {
        $adminId = Auth::guard('admin')->id();

        if (! $adminId) {
            return false;
        }

        return VendorAcquisitionCommission::where('admin_id', $adminId)
            ->where('status', 'active')
            ->exists();
    }

    protected function countPublicWishlistGroups(): int
    {
        if (! class_exists(WishlistGroup::class)) {
            return 0;
        }
        try {
            return (int) WishlistGroup::query()->where('is_public', true)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingVendors(): int
    {
        if (! class_exists(Vendor::class)) {
            return 0;
        }
        try {
            return (int) Vendor::query()->where('global_status', VendorGlobalStatus::Pending->value)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingProductCertifications(): int
    {
        if (! class_exists(VendorProductCertification::class)) {
            return 0;
        }
        try {
            return (int) VendorProductCertification::query()->where('status', 'pending')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingProductRequests(): int
    {
        try {
            return (int) ProductRequest::query()->pending()->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingVendorChangeRequests(): int
    {
        if (! class_exists(VendorChangeRequest::class)) {
            return 0;
        }
        try {
            return (int) VendorChangeRequest::query()->where('status', 'pending')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countOpenTickets(): int
    {
        try {
            return (int) SupportTicket::query()->where('status', SupportTicketStatus::Open->value)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingMarketerCampaigns(): int
    {
        try {
            return (int) MarketerCampaign::query()->where('status', 'pending_admin')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingMarketers(): int
    {
        try {
            return (int) Marketer::query()->where('global_status', 'pending')->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countActiveCartCardOffers(): int
    {
        if (! class_exists(CartCardOffer::class)) {
            return 0;
        }
        try {
            return (int) CartCardOffer::query()->active()->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countPendingClassifieds(): int
    {
        try {
            return (int) ClassifiedListing::query()->where('status', ClassifiedListingStatus::PendingReview->value)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function hasInstallmentPaymentMethods(): bool
    {
        // BNPL installment badge removed — country_payment_methods table no longer exists.
        // Re-enable when BNPL gateways are added to the payment_gateways table.
        return false;
    }

    protected function countPendingTravelPackages(): int
    {
        try {
            return (int) TravelPackage::query()->where('status', TravelPackageStatus::PendingReview->value)->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function countDraftBookableUnits(): int
    {
        try {
            return (int) BookableUnit::where('status', 'draft')->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}
