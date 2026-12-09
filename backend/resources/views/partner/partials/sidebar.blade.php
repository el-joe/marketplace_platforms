@php
    $vendorAdmin = auth()->guard('vendor')->user();
    $vendor = $vendorAdmin?->vendor;
    $isClassifiedVendor = $vendor?->isClassifiedVendor() ?? false;
    $isProductVendor = ! $isClassifiedVendor;
    $pendingZoneAlerts = $vendor && $isProductVendor
        ? \App\Models\VendorExceptionalZoneAlert::where('vendor_id', $vendor->id)->where('status', 'pending')->count()
        : 0;
    $awaitingPaymentAdBookings = $vendor
        ? \App\Models\PaidAdBooking::where('advertiser_type', 'vendor')->where('vendor_id', $vendor->id)
            ->where('status', 'approved')->where('payment_status', 'unpaid')->count()
        : 0;
@endphp

{{-- Redesign 2026-12: white rail, teal active state, 264px expanded / 72px collapsed, off-canvas drawer
     below 768px. #sidebar / #sidebar-nav / #sidebar-search / #sidebar-toggle / #sidebar-backdrop are the
     hooks used by resources/js/components/layout.js (collapse, mobile drawer, menu search).
     Every item, condition and route is unchanged from the previous sidebar — only the grouping/order
     changed (mapping table: docs/design-refactor/impl/partner.md). --}}
<aside id="sidebar" class="pn-sidebar" aria-label="{{ __('partner.nav.main') }}">

    {{-- Brand --}}
    <div class="pn-brand">
        <a href="{{ route('partner.dashboard') }}" class="pn-brand-link">
            <span class="pn-brand-mark" aria-hidden="true">N</span>
            <span class="pn-brand-text sidebar-label">
                <span class="pn-brand-name">Nawy</span>
                <span class="pn-brand-chip">{{ __('partner.nav.for_sellers') }}</span>
            </span>
        </a>
        <button type="button" id="sidebar-toggle" class="pn-icon-btn pn-collapse-btn"
                aria-label="{{ __('admin.nav.toggle_sidebar') }}" title="{{ __('admin.nav.toggle_sidebar') }}">
            <x-heroicon name="bars-3" class="w-5 h-5" />
        </button>
    </div>

    {{-- Menu search (filters the links below; Ctrl/⌘+K or "/" focuses it) --}}
    <div class="pn-search sidebar-label">
        <x-heroicon name="magnifying-glass" class="pn-search-icon" />
        <input type="search" id="sidebar-search" class="pn-search-input" autocomplete="off"
               placeholder="{{ __('admin.nav.search_menu') }}" aria-label="{{ __('admin.nav.search_menu') }}" title="{{ __('admin.nav.search_menu_hint') }}">
        <kbd class="pn-search-kbd" dir="ltr">/</kbd>
    </div>

    {{-- Nav --}}
    <nav id="sidebar-nav" class="pn-nav">

        {{-- Overview (ungrouped, always visible) --}}
        <x-partner-nav-item route="partner.dashboard" icon="home" :label="__('partner.nav.home')" />
        <x-partner-nav-item route="partner.notifications.index" icon="bell" :label="__('partner.nav.notifications')" />
        @if($isProductVendor)
            <x-partner-nav-item route="partner.performance.index" icon="chart-bar" :label="__('partner.nav.performance')" match="partner.performance.*" />
        @endif

        @if($isProductVendor)
        {{-- Orders & after-sales --}}
        <x-partner-nav-group :label="__('partner.nav.orders')">
            <x-partner-nav-item route="partner.orders.index" icon="shopping-cart" :label="__('partner.nav.my_orders')" match="partner.orders.*" />
            @if($vendorAdmin?->can('loyalty.instore') && \App\Services\Loyalty\VendorInstoreSaleService::isAvailable($vendor))
                <x-partner-nav-item route="partner.loyalty-sales.index" icon="star" :label="__('loyalty.vendor_instore.nav')" match="partner.loyalty-sales.*" />
            @endif
            <x-partner-nav-item route="partner.returns.index" icon="arrow-uturn-left" :label="__('partner.nav.returns')" match="partner.returns.*" />
            <x-partner-nav-item route="partner.warranty-claims.index" icon="shield-check" :label="__('partner.nav.warranty_claims')" match="partner.warranty-claims.*" />
            <x-partner-nav-item route="partner.warranty-purchases.index" icon="check-circle" :label="__('partner.nav.warranty_purchases')" match="partner.warranty-purchases.*" />
            <x-partner-nav-item route="partner.claims.index" icon="shield-exclamation" :label="__('partner.nav.claims')" match="partner.claims.*" />
            <x-partner-nav-item route="partner.disputes.index" icon="scale" :label="__('partner.nav.disputes')" match="partner.disputes.*" />
        </x-partner-nav-group>

        {{-- Catalog & inventory --}}
        <x-partner-nav-group :label="__('partner.nav.catalog')">
            <x-partner-nav-item route="partner.listings.index" icon="tag" :label="__('partner.nav.listings')" match="partner.listings.*" />
            @if($vendorAdmin?->can('listings.view'))
                <x-partner-nav-item route="partner.product-requests.index" icon="squares-plus" :label="__('partner.nav.product_requests')" match="partner.product-requests.*" />
                <x-partner-nav-item route="partner.brand-requests.index" icon="tag" :label="__('brand_requests.title')" match="partner.brand-requests.*" />
            @endif
            <x-partner-nav-item route="partner.size-guides.index" icon="table-cells" :label="__('partner.nav.size_guides')" match="partner.size-guides.*" />
            <x-partner-nav-item route="partner.inventory.index" icon="cube" :label="__('partner.nav.inventory')" match="partner.inventory.*" />
            <x-partner-nav-item route="partner.change-requests.index" icon="pencil-square" :label="__('partner.nav.change_requests')" match="partner.change-requests.*" />
            <x-partner-nav-item route="partner.ai.usage" icon="sparkles" :label="__('ai.cost_share.title')" />
            <x-partner-nav-item route="partner.tools.weight-calculator" icon="adjustments-horizontal" :label="__('partner.weight_calculator.title')" />
        </x-partner-nav-group>

        {{-- Fulfillment & storage --}}
        <x-partner-nav-group :label="__('partner.nav.fulfillment_storage')">
            <x-partner-nav-item route="partner.fulfillment.index" icon="rectangle-stack" :label="__('partner.nav.fulfillment')" match="partner.fulfillment.*" />
            <x-partner-nav-item route="partner.warehouses.index" icon="building-storefront" :label="__('partner.nav.warehouses')"
                                :match="['partner.warehouses.create', 'partner.warehouses.show', 'partner.warehouses.inventory.movements']" />
            <x-partner-nav-item route="partner.warehouses.transfers.index" icon="arrow-path" :label="__('partner.nav.transfers')" match="partner.warehouses.transfers.*" />
            {{-- <x-partner-nav-item route="partner.city-surcharges.index" icon="map-pin" label="City Shipping Surcharges" /> --}}
            <x-partner-nav-item route="partner.exceptional-zone-alerts.index" icon="exclamation-triangle" :label="__('partner.nav.exceptional_zones')" :badge="$pendingZoneAlerts ?: null" />
            <x-partner-nav-item route="partner.packaging-supplies.index" icon="archive-box" :label="__('partner.nav.packaging_supplies')" match="partner.packaging-supplies.*" />
            <x-partner-nav-item route="partner.fbn-removals.index" icon="arrow-uturn-left" :label="__('fbn_removal.partner.nav')" match="partner.fbn-removals.*" />
        </x-partner-nav-group>
        @endif

        @if($isClassifiedVendor)
        {{-- Classifieds (classified vendors only) --}}
        <x-partner-nav-group :label="__('partner.nav.open_market')">
            <x-partner-nav-item route="partner.classifieds.index" icon="squares-plus" :label="__('partner.nav.my_classifieds')" match="partner.classifieds.*" />
            <x-partner-nav-item route="partner.marketer-campaigns.index" icon="user-group" :label="__('partner.nav.vendor_campaigns_created')" match="partner.marketer-campaigns.*" />
        </x-partner-nav-group>
        @endif

        {{-- Promotions & ads (was: Vendor Campaigns + Marketing + Advertising) --}}
        <x-partner-nav-group :label="__('partner.nav.group_promotions')">
            @if($isProductVendor)
                <x-partner-nav-item route="partner.flash-sales.index" icon="bolt" :label="__('partner.nav.flash_sales')" match="partner.flash-sales.*" />
                @if(auth('vendor')->user()?->can('campaigns.manage'))
                    <x-partner-nav-item route="partner.campaign-proposals.index" icon="clipboard-document-list" :label="__('promotions.proposals.title')" match="partner.campaign-proposals.*" />
                @endif
                <x-partner-nav-item route="partner.coupons.index" icon="ticket" :label="__('partner.nav.coupons')" match="partner.coupons.*" />
                <x-partner-nav-item route="partner.coupon-participation.index" icon="percent-badge" :label="__('partner.coupon_participation_invitations')" />
                <x-partner-nav-item route="partner.ads.index" icon="megaphone" :label="__('partner.nav.ads')" match="partner.ads.*" />
                <x-partner-nav-item route="partner.nawy-promotions.index" icon="link" :label="__('platform_promo.partner.title')" />
                <x-partner-nav-item route="partner.marketer-campaigns.index" icon="user-group" :label="__('partner.nav.vendor_campaigns_created')" match="partner.marketer-campaigns.*" />
                <x-partner-nav-item route="partner.offers-market.index" icon="gift" :label="__('affiliate_pool.partner.button')" match="partner.offers-market.*" />
            @endif
            <x-partner-nav-item route="partner.ad-slots.index" icon="computer-desktop" :label="__('partner.nav.nawy_ads')" match="partner.ad-slots.*" />
            <x-partner-nav-item route="partner.ad-bookings.index" icon="calendar" :label="__('partner.nav.ad_bookings')" :badge="$awaitingPaymentAdBookings ?: null" match="partner.ad-bookings.*" />
        </x-partner-nav-group>

        {{-- Finance --}}
        <x-partner-nav-group :label="__('partner.nav.finance')">
            <x-partner-nav-item route="partner.payouts.index" icon="banknotes" :label="__('partner.nav.payouts')" match="partner.payouts.*" />
            <x-partner-nav-item route="partner.finance.transactions" icon="arrow-trending-up" :label="__('partner.nav.transactions')" />
            <x-partner-nav-item route="partner.finance.sales-report" icon="document-text" :label="__('partner.finance.sales_report')" />
            <x-partner-nav-item route="partner.wallet.index" icon="wallet" :label="__('partner.nav.wallet')" match="partner.wallet.*" />
            <x-partner-nav-item route="partner.subscription.index" icon="star" :label="__('partner.nav.subscription')" match="partner.subscription.*" />
        </x-partner-nav-group>

        {{-- Contracts (both vendor types) --}}
        <x-partner-nav-group :label="__('partner.contracts.nav_group')">
            <x-partner-nav-item route="partner.legal.index" icon="book-open" :label="__('partner.legal.nav')" match="partner.legal.*" />
            <x-partner-nav-item route="partner.contracts.pending" icon="pencil-square" :label="__('partner.contracts.nav_pending')" />
            <x-partner-nav-item route="partner.contracts.history" icon="archive-box" :label="__('partner.contracts.nav_history')" />
        </x-partner-nav-group>

        {{-- Store & account (was: Settings + Developer) --}}
        <x-partner-nav-group :label="__('partner.nav.group_store_account')">
            <x-partner-nav-item route="partner.profile.index" icon="building-storefront" :label="__('partner.nav.my_profile')" match="partner.profile.*" />
            <x-partner-nav-item route="partner.payment-methods.index" icon="banknotes" :label="__('partner.payment_methods.title')" match="partner.payment-methods.*" />
            <x-partner-nav-item route="partner.bank-accounts.index" icon="lock-closed" :label="__('partner.nav.bank_accounts')" match="partner.bank-accounts.*" />
            <x-partner-nav-item route="partner.documents.index" icon="document-text" :label="__('partner.nav.documents')" />
            @if ($vendorAdmin?->can('team.view'))
                <x-partner-nav-item route="partner.team.index" icon="users" :label="__('partner.nav.team')" match="partner.team.*" />
            @endif
            @if ($vendorAdmin?->can('roles.view'))
                <x-partner-nav-item route="partner.roles.index" icon="key" :label="__('partner.nav.roles')" match="partner.roles.*" />
            @endif
            <x-partner-nav-item route="partner.developer.index" icon="cog-6-tooth" :label="__('partner.static_text.partner_developer_index.developer_api')" match="partner.developer.*" />
        </x-partner-nav-group>

        {{-- Support (ungrouped) --}}
        <x-partner-nav-item route="partner.support.tickets.index" icon="information-circle" :label="__('partner.nav.support')" match="partner.support.*" />

        <p id="sidebar-search-empty" class="pn-search-empty hidden">{{ __('admin.nav.search_menu_empty') }}</p>
    </nav>

    {{-- Bottom: logout --}}
    <div class="pn-sidebar-footer">
        <form method="POST" action="{{ route('partner.logout') }}">
            @csrf
            <button type="submit" class="pn-item pn-logout" title="{{ __('partner.nav.logout') }}">
                <x-heroicon name="arrow-right-on-rectangle" class="pn-item-icon rtl:-scale-x-100" />
                <span class="pn-item-label sidebar-label">{{ __('partner.nav.logout') }}</span>
            </button>
        </form>
    </div>

</aside>

{{-- Mobile drawer backdrop (layout.js closes the drawer on click / Esc) --}}
<div id="sidebar-backdrop" aria-hidden="true"></div>
