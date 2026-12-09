<!DOCTYPE html>
<html lang="{{ session('locale', 'ar') }}" dir="{{ session('locale', 'ar') === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('marketer.portal_title')) | {{ __('marketer.brand_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/marketer/app.js'])
    @stack('head')
    @stack('styles')
    <style>[x-cloak]{display:none!important}</style>
    <script>
    window.__formErrors = {{ Js::from($errors->getMessages()) }};
    window.trans = {{ Js::from(['marketer' => __('js.marketer'), 'shared' => __('js.shared')]) }};
    window.t = window.t || function (path, vars) {
        const parts = String(path).split('.');
        let cur = window.trans || {};
        for (const part of parts) {
            cur = cur == null ? undefined : cur[part];
            if (cur === undefined) return path;
        }
        if (typeof cur === 'string' && vars) {
            return cur.replace(/\{(\w+)\}/g, (_, key) => (vars[key] ?? ''));
        }
        return cur;
    };
    </script>
</head>
<body class="mk-body bg-gray-50 text-gray-900 antialiased {{ app()->getLocale() === 'ar' ? 'font-cairo' : 'font-inter' }}">

    @php
        $marketerAdmin = auth()->guard('marketer')->user();
        $marketer = $marketerAdmin?->marketer;
        $pendingInvitations = $marketer
            ? \App\Models\MarketerCampaignInvitation::where('marketer_id', $marketer->id)->where('status', 'pending')->count()
            : 0;
        $pendingFlashSaleInvites = $marketer
            ? \App\Models\FlashSaleMarketerInvitation::where('marketer_id', $marketer->id)->where('status', 'pending')->count()
            : 0;
        $openSpecialRequests = 0;
        if ($marketer && $marketer->isBroker()) {
            $openSpecialRequests = \Illuminate\Support\Facades\Cache::remember('marketer:special-requests-count:' . $marketer->id, 60, function () use ($marketer) {
                $bp = $marketer->marketerProfile;
                return $bp ? \App\Models\CustomerSpecialRequest::matchingBroker($bp)->count() : 0;
            });
        }
    @endphp

    @php
        // Redesign 2026-12: the sidebar is a grouped config. Route names, routeIs() patterns,
        // visibility conditions and badge variables are identical to the previous flat list.
        $mkIsAr = app()->getLocale() === 'ar';
        $mkT = fn (string $en, string $ar): string => $mkIsAr ? $ar : $en;
        $mkIsBroker = $marketer && $marketer->isBroker();
        $mkSvg = [
            'chat' => 'M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155',
            'lifebuoy' => 'M16.712 4.33a9.027 9.027 0 0 1 1.652 1.306c.51.51.944 1.064 1.306 1.652M16.712 4.33l-3.448 4.138m3.448-4.138a9.014 9.014 0 0 0-9.424 0M19.67 7.288l-4.138 3.448m4.138-3.448a9.014 9.014 0 0 1 0 9.424m-4.138-5.976a3.736 3.736 0 0 0-.88-1.388 3.737 3.737 0 0 0-1.388-.88m2.268 2.268a3.765 3.765 0 0 1 0 2.528m-2.268-4.796a3.765 3.765 0 0 0-2.528 0m4.796 4.796c-.181.506-.475.982-.88 1.388a3.736 3.736 0 0 1-1.388.88m2.268-2.268 4.138 3.448m0 0a9.027 9.027 0 0 1-1.306 1.652c-.51.51-1.064.944-1.652 1.306m0 0-3.448-4.138m3.448 4.138a9.014 9.014 0 0 1-9.424 0m5.976-4.138a3.765 3.765 0 0 1-2.528 0m0 0a3.736 3.736 0 0 1-1.388-.88 3.737 3.737 0 0 1-.88-1.388m2.268 2.268L7.288 19.67m0 0a9.024 9.024 0 0 1-1.652-1.306 9.027 9.027 0 0 1-1.306-1.652m0 0 4.138-3.448M4.33 16.712a9.014 9.014 0 0 1 0-9.424m4.138 5.976a3.765 3.765 0 0 1 0-2.528m0 0c.181-.506.475-.982.88-1.388a3.736 3.736 0 0 1 1.388-.88m-2.268 2.268L4.33 7.288m6.406 1.18L7.288 4.33m0 0a9.024 9.024 0 0 0-1.652 1.306A9.025 9.025 0 0 0 4.33 7.288',
            'qr' => 'M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5ZM6.75 6.75h.75v.75h-.75v-.75ZM6.75 16.5h.75v.75h-.75v-.75ZM16.5 6.75h.75v.75h-.75v-.75ZM13.5 13.5h.75v.75h-.75v-.75ZM13.5 19.5h.75v.75h-.75v-.75ZM19.5 13.5h.75v.75h-.75v-.75ZM19.5 19.5h.75v.75h-.75v-.75ZM16.5 16.5h.75v.75h-.75v-.75Z',
        ];
        $mkNav = [
            [
                'label' => $mkT('Overview', 'نظرة عامة'),
                'items' => [
                    ['route' => 'marketer.dashboard', 'active' => ['marketer.dashboard'], 'label' => __('marketer.static_text.layouts_marketer.statistics'), 'icon' => 'squares-2x2'],
                    ['route' => 'marketer.conversations.index', 'active' => ['marketer.conversations.*'], 'label' => __('marketer.conversations'), 'svg' => 'chat', 'chatBadge' => true],
                ],
            ],
            [
                'label' => $mkT('Campaigns & offers', 'الحملات والعروض'),
                'items' => [
                    ['route' => 'marketer.invitations.index', 'active' => ['marketer.invitations.*'], 'label' => __('marketer.nav.campaign_invitations'), 'icon' => 'envelope', 'badge' => $pendingInvitations],
                    ['route' => 'marketer.campaigns.active', 'active' => ['marketer.campaigns.active'], 'label' => __('marketer.static_text.layouts_marketer.active_campaigns'), 'icon' => 'play-circle'],
                    ['route' => 'marketer.campaigns.finished', 'active' => ['marketer.campaigns.finished'], 'label' => __('marketer.static_text.layouts_marketer.finished_campaigns'), 'icon' => 'check-circle'],
                    ['route' => 'marketer.offers.index', 'active' => ['marketer.offers.index', 'marketer.offers.show', 'marketer.offers.claimed'], 'label' => __('affiliate_pool.marketer.nav'), 'icon' => 'shopping-cart'],
                    ['route' => 'marketer.challenges.index', 'active' => ['marketer.challenges.*'], 'label' => __('marketer_challenges.marketer.title'), 'icon' => 'trophy'],
                    ['route' => 'marketer.samples.index', 'active' => ['marketer.samples.*'], 'label' => __('marketer.static_text.layouts_marketer.samples'), 'icon' => 'gift'],
                ],
            ],
            [
                'label' => $mkT('Links & tracking', 'الروابط والتتبع'),
                'items' => [
                    ['route' => 'marketer.orders.index', 'active' => ['marketer.orders.*'], 'label' => __('marketer.static_text.layouts_marketer.orders'), 'icon' => 'clipboard-document-list'],
                    ['route' => 'marketer.reports.index', 'active' => ['marketer.reports.*'], 'label' => __('marketer.static_text.layouts_marketer.reports'), 'icon' => 'chart-bar'],
                    ['route' => 'marketer.campaigns.promoted-by-others', 'active' => ['marketer.campaigns.promoted-by-others'], 'label' => __('marketer.campaigns.peer.nav_promoted'), 'icon' => 'megaphone'],
                ],
            ],
            [
                'label' => $mkT('Deals & jobs', 'الصفقات والمهام'),
                'items' => [
                    ['route' => 'marketer.special-requests.index', 'active' => ['marketer.special-requests.*'], 'label' => __('marketer.nav.special_requests'), 'icon' => 'inbox', 'badge' => $openSpecialRequests, 'show' => $mkIsBroker],
                    ['route' => 'marketer.campaigns.peer-products', 'active' => ['marketer.campaigns.peer-products'], 'label' => __('marketer.campaigns.peer.nav_browse'), 'icon' => 'user-group'],
                    ['route' => 'marketer.offers.classifieds', 'active' => ['marketer.offers.classifieds'], 'label' => __('affiliate_pool.classified.nav'), 'icon' => 'link'],
                    ['route' => 'marketer.exclusive-contracts.index', 'active' => ['marketer.exclusive-contracts.*'], 'label' => __('marketer.exclusive_contracts'), 'icon' => 'shield-check'],
                ],
            ],
            [
                'label' => $mkT('Selling', 'البيع'),
                'items' => [
                    ['route' => 'marketer.listings.index', 'active' => ['marketer.listings.*'], 'label' => __('marketer.static_text.layouts_marketer.product_listings'), 'icon' => 'building-storefront'],
                    ['route' => 'marketer.inventory.index', 'active' => ['marketer.inventory.*'], 'label' => __('marketer.inventory_ui.title'), 'icon' => 'archive-box'],
                    ['route' => 'marketer.product-requests.index', 'active' => ['marketer.product-requests.*'], 'label' => __('marketer.static_text.layouts_marketer.product_requests'), 'icon' => 'squares-plus'],
                    ['route' => 'marketer.classified-listings.index', 'active' => ['marketer.classified-listings.*'], 'label' => __('marketer.classified_listings'), 'icon' => 'rectangle-stack', 'badge' => $unreadInquiries ?? 0],
                    ['route' => 'marketer.flash-sales.index', 'active' => ['marketer.flash-sales.*'], 'label' => __('marketer.nav.flash_sales'), 'icon' => 'bolt', 'badge' => $pendingFlashSaleInvites],
                    ['route' => 'marketer.coupon-participation.index', 'active' => ['marketer.coupon-participation.*'], 'label' => __('marketer.static_text.layouts_marketer.voucher_share_invitations'), 'icon' => 'ticket'],
                    ['route' => 'marketer.promote.index', 'active' => ['marketer.promote.*'], 'except' => ['marketer.promote.bookings.*'], 'label' => __('marketer.static_text.layouts_marketer.paid_promotion'), 'icon' => 'sparkles'],
                    ['route' => 'marketer.promote.bookings.index', 'active' => ['marketer.promote.bookings.*'], 'label' => __('marketer.promote.bookings_title'), 'icon' => 'calendar'],
                    ['route' => 'marketer.ad-packages.index', 'active' => ['marketer.ad-packages.*'], 'label' => __('marketer.ad_packages'), 'icon' => 'star'],
                ],
            ],
            [
                'label' => $mkT('Earnings & payouts', 'الأرباح والسحب'),
                'items' => [
                    ['route' => 'marketer.finance.commissions', 'active' => ['marketer.finance.commissions'], 'label' => __('marketer.static_text.layouts_marketer.commissions'), 'icon' => 'percent-badge'],
                    ['route' => 'marketer.finance.wallet', 'active' => ['marketer.finance.wallet'], 'label' => __('marketer.static_text.layouts_marketer.wallet'), 'icon' => 'wallet'],
                ],
            ],
            [
                'label' => $mkT('Account & support', 'الحساب والدعم'),
                'items' => [
                    ['route' => 'marketer.profile', 'active' => ['marketer.profile'], 'label' => __('marketer.static_text.layouts_marketer.profile'), 'icon' => 'user-circle'],
                    ['route' => 'marketer.contracts.index', 'active' => ['marketer.contracts.*', 'marketer.contract.*'], 'label' => __('contracts.marketer.my_contracts'), 'icon' => 'document-text'],
                    ['route' => 'marketer.support.index', 'active' => ['marketer.support.*'], 'label' => __('marketer.static_text.layouts_marketer.technical_support'), 'svg' => 'lifebuoy'],
                ],
            ],
        ];
        $mkTypeLabel = $marketer ? ($marketer->isInfluencer() ? __('marketer.nav.type_influencer') : ($marketer->isBroker() ? __('marketer.nav.type_broker') : __('marketer.nav.type_affiliate'))) : null;
    @endphp

    <div id="mk-shell" class="min-h-screen">

        {{-- Sidebar: white rail, violet identity (off-canvas drawer below lg) --}}
        <aside id="mk-sidebar" class="mk-rail" aria-label="{{ __('marketer.portal_title') }}">

            {{-- Brand --}}
            <div class="mk-brand">
                <img src="{{ asset('images/nawy_logo_transparent.png') }}" alt="{{ __('marketer.brand_name') }}" class="h-9 w-9 object-contain shrink-0">
                <div class="min-w-0">
                    <div class="text-sm font-bold text-gray-900 leading-tight truncate">{{ __('marketer.brand_name') }}</div>
                    <span class="mk-panel-chip">{{ __('marketer.portal_title') }}</span>
                </div>
                <button type="button" class="mk-icon-btn ms-auto lg:hidden" data-mk-drawer-close aria-label="{{ $mkT('Close menu', 'إغلاق القائمة') }}">
                    <x-heroicon name="x-mark" class="w-5 h-5" />
                </button>
            </div>

            {{-- Marketer identity + type badge --}}
            @if($marketer)
            <div class="mk-identity">
                <div class="mk-avatar">{{ mb_strtoupper(mb_substr((string) $marketer->name, 0, 1)) ?: 'M' }}</div>
                <div class="min-w-0">
                    <div class="text-sm font-semibold text-gray-800 truncate">{{ $marketer->name }}</div>
                    <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold
                        {{ $marketer->isInfluencer() ? 'bg-violet-100 text-violet-800' : ($marketer->isBroker() ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800') }}">
                        {{ $mkTypeLabel }}
                    </span>
                </div>
            </div>
            @endif

            {{-- Nav --}}
            <nav id="mk-nav" class="mk-nav" aria-label="{{ __('marketer.portal_title') }}">
                @foreach($mkNav as $mkGroup)
                    @php
                        $mkItems = array_filter($mkGroup['items'], fn ($i) => $i['show'] ?? true);
                    @endphp
                    @if(count($mkItems))
                    <div class="mk-nav-group">
                        <div class="mk-nav-label">{{ $mkGroup['label'] }}</div>
                        @foreach($mkItems as $mkItem)
                            @php
                                $mkActive = request()->routeIs(...$mkItem['active'])
                                    && ! (isset($mkItem['except']) && request()->routeIs(...$mkItem['except']));
                            @endphp
                            <a href="{{ route($mkItem['route']) }}"
                               class="mk-nav-link {{ $mkActive ? 'is-active' : '' }}"
                               @if($mkActive) aria-current="page" @endif>
                                @if(isset($mkItem['svg']))
                                    <svg class="mk-nav-icon" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $mkSvg[$mkItem['svg']] }}"/></svg>
                                @else
                                    <x-heroicon :name="$mkItem['icon']" class="mk-nav-icon" />
                                @endif
                                <span class="min-w-0 flex-1 truncate">{{ $mkItem['label'] }}</span>
                                @if(! empty($mkItem['chatBadge']))
                                    <span id="chat-unread-badge" data-count="{{ (int) ($unreadMessages ?? 0) }}"
                                          class="mk-badge {{ ($unreadMessages ?? 0) > 0 ? 'flex' : 'hidden' }}">{{ $unreadMessages ?? 0 }}</span>
                                @elseif(($mkItem['badge'] ?? 0) > 0)
                                    <span class="mk-badge flex">{{ $mkItem['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    @endif
                @endforeach
            </nav>

            {{-- Logout --}}
            <div class="mk-rail-footer">
                @if($marketerAdmin?->name)
                    <div class="px-3 pb-2 text-xs text-gray-400 truncate">{{ $marketerAdmin->name }}</div>
                @endif
                <form method="POST" action="{{ route('marketer.logout') }}">
                    @csrf
                    <button type="submit" class="mk-nav-link w-full text-red-600 hover:bg-red-50 hover:text-red-700">
                        <x-heroicon name="arrow-right-on-rectangle" class="mk-nav-icon text-red-500 rtl:-scale-x-100" />
                        <span>{{ __('marketer.static_text.layouts_marketer.log_out') }}</span>
                    </button>
                </form>
            </div>

        </aside>

        {{-- Drawer backdrop (mobile/tablet only) --}}
        <div id="mk-backdrop" class="mk-backdrop" data-mk-drawer-close aria-hidden="true"></div>

        {{-- Main Content --}}
        <div id="mk-content" class="mk-content">

            {{-- Topbar --}}
            <header class="mk-topbar">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button" id="mk-drawer-toggle" class="mk-icon-btn lg:hidden"
                            aria-controls="mk-sidebar" aria-expanded="false" aria-label="{{ $mkT('Open menu', 'فتح القائمة') }}">
                        <x-heroicon name="bars-3" class="w-6 h-6" />
                    </button>
                    <h1 class="text-base sm:text-lg font-bold text-gray-900 truncate">@yield('page-title', __('marketer.portal_title'))</h1>
                </div>
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    {{-- Pending status badge --}}
                    @if($marketer && $marketer->global_status?->value === 'pending')
                        <span class="hidden md:inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                            {{ __('marketer.static_text.layouts_marketer.your_account_is_under_review') }}
                        </span>
                    @endif
                    <x-page-help />
        <x-notification-bell guard="marketer" />
                <form method="POST" action="{{ route('marketer.locale.switch') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 hover:text-gray-900">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</button>
                </form>
                    <span class="hidden sm:inline text-sm text-gray-500 max-w-[10rem] truncate">{{ $marketerAdmin?->name }}</span>
                </div>
            </header>
            @if($marketer && $marketer->global_status?->value === 'pending')
                <div class="md:hidden px-4 py-2 bg-amber-50 border-b border-amber-200 text-xs font-semibold text-amber-800">
                    {{ __('marketer.static_text.layouts_marketer.your_account_is_under_review') }}
                </div>
            @endif

            <main class="mk-main">
                @if(session('success'))
                    <div class="mb-4 px-4 py-3 rounded-xl border border-green-200 bg-green-50 text-sm text-green-800">{{ session('success') }}</div>
                @endif
                @if(session('warning'))
                    <div class="mb-4 px-4 py-3 rounded-xl border border-amber-200 bg-amber-50 text-sm text-amber-800" data-testid="flash-warning">{{ session('warning') }}</div>
                @endif
                @if(session('error'))
                    <div class="mb-4 px-4 py-3 rounded-xl border border-red-200 bg-red-50 text-sm text-red-800">{{ session('error') }}</div>
                @endif
                @if(session('status'))
                    <div class="mb-4 px-4 py-3 rounded-xl border border-blue-200 bg-blue-50 text-sm text-blue-800">{{ session('status') }}</div>
                @endif

                @yield('content')
            </main>
        </div>

    </div>

    <script>
    (function () {
        // Redesign 2026-12: presentational off-canvas drawer for the sidebar (< lg).
        var sidebar = document.getElementById('mk-sidebar');
        var toggle = document.getElementById('mk-drawer-toggle');
        if (!sidebar) return;
        function setOpen(open) {
            sidebar.classList.toggle('open', open);
            document.body.classList.toggle('mk-drawer-open', open);
            if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (toggle) toggle.addEventListener('click', function () { setOpen(!sidebar.classList.contains('open')); });
        document.querySelectorAll('[data-mk-drawer-close]').forEach(function (el) {
            el.addEventListener('click', function () { setOpen(false); });
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && sidebar.classList.contains('open')) setOpen(false); });
        window.matchMedia('(min-width: 1024px)').addEventListener('change', function (mq) { if (mq.matches) setOpen(false); });
        // Keep the active item visible inside the scrolling rail.
        var nav = document.getElementById('mk-nav');
        var active = nav && nav.querySelector('.mk-nav-link.is-active');
        if (active && active.offsetTop > nav.clientHeight - 48) {
            nav.scrollTop = active.offsetTop - nav.clientHeight / 2;
        }
    })();
    </script>

    @auth('marketer')
    <script>
    (function () {
        // Global chat alerts: pop sound + sidebar badge on every panel page.
        let ctx = null;
        function audio() {
            try {
                ctx = ctx || new (window.AudioContext || window.webkitAudioContext)();
                if (ctx.state === 'suspended') ctx.resume();
            } catch (e) {}
            return ctx;
        }
        // Browsers keep audio locked until a user gesture, so unlock on first interaction.
        ['pointerdown', 'keydown', 'touchstart'].forEach((ev) =>
            window.addEventListener(ev, audio, { once: true, passive: true }));

        window.playChatPop = function () {
            const c = audio();
            if (!c || c.state !== 'running') return;
            const now = c.currentTime;
            [[660, 0], [990, 0.09]].forEach(([freq, start]) => {
                const osc = c.createOscillator();
                const gain = c.createGain();
                osc.frequency.value = freq;
                gain.gain.setValueAtTime(0.0001, now + start);
                gain.gain.exponentialRampToValueAtTime(0.25, now + start + 0.015);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + start + 0.18);
                osc.connect(gain).connect(c.destination);
                osc.start(now + start);
                osc.stop(now + start + 0.2);
            });
        };

        const badge = document.getElementById('chat-unread-badge');
        // The server is the source of truth (counts unread conversations, not messages).
        window.refreshChatBadge = function () {
            if (!badge) return;
            fetch(@json(route('marketer.conversations.unread-count')), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then((r) => (r.ok ? r.json() : null))
                .then((j) => {
                    if (!j) return;
                    badge.dataset.count = j.count;
                    badge.textContent = j.count > 9 ? '9+' : j.count;
                    badge.classList.toggle('hidden', j.count === 0);
                    badge.classList.toggle('flex', j.count > 0);
                })
                .catch(() => {});
        };

        const marketerId = @json((string) auth('marketer')->user()->marketer_id);
        const subscribe = () => {
            if (!window.Echo) return false;
            window.Echo.private('marketer-chat.' + marketerId).listen('.message.sent', (e) => {
                if (e.message.sender_type !== 'customer') return;
                window.playChatPop();
                // Slight delay lets the open thread mark itself read before we recount.
                setTimeout(window.refreshChatBadge, e.conversation_id === window.activeChatConversationId ? 800 : 0);
            });
            return true;
        };
        if (!subscribe()) window.addEventListener('load', subscribe);
    })();
    </script>
    @endauth
    @stack('scripts')
</body>
</html>
