@extends('layouts.travel-agency')

@section('title', __('travel.dashboard.title'))

@section('content')
<div class="space-y-6">
    <h1 class="text-xl sm:text-2xl font-bold text-gray-900"> {{ __('travel.dashboard.welcome_message') }} {{ $agency->name }}</h1>

    @php
        // Redesign 2026-12: tiles become links only when the viewer can open the target route.
        // Same check as TravelAgencyPermissionMiddleware (owner, or can(<perm>)), so no access changes.
        $taViewer = auth()->guard('travel_agency')->user();
        $taCanOpen = fn (string $perm): bool => (bool) ($taViewer && ($taViewer->is_owner || $taViewer->can($perm)));
        $kpis = [
            ['label' => __('travel.dashboard.pending_documents'), 'value' => $pendingBookings, 'icon' => 'exclamation-triangle', 'tone' => 'bg-amber-50 text-amber-700', 'perm' => 'bookings.view', 'href' => route('travel-agency.bookings.index', ['status' => 'pending_documents'])],
            ['label' => __('travel.dashboard.new_inquiries'), 'value' => $newInquiries, 'icon' => 'inbox', 'tone' => 'bg-rose-50 text-rose-700', 'perm' => 'inquiries.view', 'href' => route('travel-agency.inquiries.index', ['status' => 'new'])],
            ['label' => __('travel.dashboard.pending_review'), 'value' => $packageCounts['pending_review'] ?? 0, 'icon' => 'clock', 'tone' => 'bg-amber-50 text-amber-700', 'perm' => 'packages.view', 'href' => route('travel-agency.packages.index', ['status' => 'pending_review'])],
            ['label' => __('travel.dashboard.active_packages'), 'value' => $packageCounts['active'] ?? 0, 'icon' => 'globe-alt', 'tone' => 'bg-emerald-50 text-emerald-700', 'perm' => 'packages.view', 'href' => route('travel-agency.packages.index', ['status' => 'active'])],
            ['label' => __('travel.dashboard.total_bookings'), 'value' => $totalBookings, 'icon' => 'calendar', 'tone' => 'bg-sky-50 text-sky-700', 'perm' => 'bookings.view', 'href' => route('travel-agency.bookings.index')],
        ];
    @endphp

    {{-- Summary KPI row (today's queue first) --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
        @foreach($kpis as $kpi)
            @php $kpiLinked = $taCanOpen($kpi['perm']); @endphp
            <{{ $kpiLinked ? 'a' : 'div' }} @if($kpiLinked) href="{{ $kpi['href'] }}" @endif class="ta-kpi">
                <span class="ta-kpi-icon {{ $kpi['tone'] }}"><x-heroicon :name="$kpi['icon']" class="w-5 h-5" /></span>
                @if($kpiLinked)<x-heroicon name="chevron-right" class="ta-kpi-go" />@endif
                <p class="ta-kpi-label">{{ $kpi['label'] }}</p>
                <p class="ta-kpi-value">{{ $kpi['value'] }}</p>
            </{{ $kpiLinked ? 'a' : 'div' }}>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Revenue by currency --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-xs font-medium text-gray-500 mb-3">{{ __('travel.dashboard.total_revenue') }}</p>
            @if($revenueByCurrency->isNotEmpty())
            <div class="flex flex-wrap gap-x-6 gap-y-2">
                @foreach($revenueByCurrency as $currency => $amount)
                <div>
                    <p class="text-2xl font-bold text-gray-900 tabular-nums"><span dir="ltr">{{ \App\Support\Money::format($amount) }}</span> <span class="text-sm font-semibold text-gray-500">{{ $currency }}</span></p>
                </div>
                @endforeach
            </div>
            @else
            <p class="text-sm text-gray-400">—</p>
            @endif
        </div>

        {{-- Package status breakdown --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5 lg:col-span-2">
            <p class="text-xs font-medium text-gray-500 mb-3">{{ __('travel.nav.packages') }}</p>
            @php
            $statuses = [
                'draft'          => ['label' => __('travel.dashboard.draft'),        'color' => 'bg-gray-100 text-gray-700'],
                'pending_review' => ['label' => __('travel.dashboard.pending_review'), 'color' => 'bg-amber-100 text-amber-700'],
                'active'         => ['label' => __('travel.dashboard.active'),         'color' => 'bg-emerald-100 text-emerald-700'],
                'sold_out'       => ['label' => __('travel.dashboard.sold_out'),       'color' => 'bg-purple-100 text-purple-700'],
                'expired'        => ['label' => __('travel.dashboard.expired'),       'color' => 'bg-gray-100 text-gray-500'],
            ];
            $pkgLinked = $taCanOpen('packages.view');
            @endphp
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                @foreach($statuses as $key => $meta)
                <{{ $pkgLinked ? 'a' : 'div' }} @if($pkgLinked) href="{{ route('travel-agency.packages.index', ['status' => $key]) }}" @endif
                    class="flex flex-col items-start gap-1.5 rounded-lg border border-gray-100 bg-gray-50 px-3 py-2.5 {{ $pkgLinked ? 'hover:border-sky-200 hover:bg-sky-50/50 transition-colors' : '' }}">
                    <span class="text-xl font-bold text-gray-900 tabular-nums">{{ $packageCounts[$key] ?? 0 }}</span>
                    <span class="inline-block px-2 py-0.5 rounded-full text-xs font-medium {{ $meta['color'] }}">
                        {{ $meta['label'] }}
                    </span>
                </{{ $pkgLinked ? 'a' : 'div' }}>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Recent bookings --}}
    @if($recentBookings->isNotEmpty())
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
            <h2 class="font-bold text-gray-900">{{ __('travel.dashboard.recent_bookings') }}</h2>
            <a href="{{ route('travel-agency.bookings.index') }}" class="text-sm text-primary-700 hover:underline">{{ __('travel.dashboard.view_all') }}</a>
        </div>
        <div class="table-responsive"><table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.booking_number') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.traveler_name') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.package_title') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.total_price') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.status') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($recentBookings as $bk)
                @php
                $bkColors = ['pending_documents'=>'bg-amber-100 text-amber-700','confirmed'=>'bg-emerald-100 text-emerald-700','cancelled'=>'bg-red-100 text-red-700','completed'=>'bg-blue-100 text-blue-700'];
                $bkLabels = ['pending_documents'=>__('travel.dashboard.status_pending_documents'),'confirmed'=>__('travel.dashboard.status_confirmed'),'cancelled'=>__('travel.dashboard.status_cancelled'),'completed'=>__('travel.dashboard.status_completed')];
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $bk->booking_number }}</td>
                    <td class="px-4 py-3 text-gray-800">{{ $bk->customer->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $bk->package->title_ar ?: $bk->package->title_en }}</td>
                    <td class="px-4 py-3 font-medium">{{ $bk->totalFormatted() }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $bkColors[$bk->status->value] ?? '' }}">
                            {{ $bkLabels[$bk->status->value] ?? $bk->status->label() }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table></div>
    </div>
    @endif

    {{-- Recent inquiries --}}
    @if($recentInquiries->isNotEmpty())
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
            <h2 class="font-bold text-gray-900">{{ __('travel.dashboard.recent_inquiries') }}</h2>
            <a href="{{ route('travel-agency.inquiries.index', ['status' => 'new']) }}" class="text-sm text-primary-700 hover:underline">{{ __('travel.dashboard.view_all') }}</a>
        </div>
        <div class="table-responsive"><table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.inquiries.contact_name') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.packages.title') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.bookings.date') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($recentInquiries as $inq)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $inq->name }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $inq->package->title_ar ?: $inq->package->title_en }}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs">{{ $inq->created_at->format('d M Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table></div>
    </div>
    @endif

    {{-- Recent packages --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
            <h2 class="font-bold text-gray-900">{{ __('travel.dashboard.recent_packages') }}</h2>
            <a href="{{ route('travel-agency.packages.create') }}"
               class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700">
                + {{ __('travel.dashboard.add_package') }}
            </a>
        </div>
        <div class="table-responsive"><table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.package_title') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.package_destination') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.package_departure_date') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.package_price') }}</th>
                    <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('travel.dashboard.data_table.package_status') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($recentPackages as $pkg)
                @php
                $colors = ['draft'=>'bg-gray-100 text-gray-600','pending_review'=>'bg-amber-100 text-amber-700','active'=>'bg-emerald-100 text-emerald-700','sold_out'=>'bg-purple-100 text-purple-700','expired'=>'bg-gray-100 text-gray-500'];
                $labels = ['draft'=>__('travel.dashboard.status_draft'),'pending_review'=>__('travel.dashboard.status_pending_review'),'active'=>__('travel.dashboard.status_active'),'sold_out'=>__('travel.dashboard.status_sold_out'),'expired'=>__('travel.dashboard.status_expired')];
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $pkg->title_ar ?: $pkg->title_en }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $pkg->destination_country }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $pkg->departure_date->format('d M Y') }}</td>
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $pkg->priceFormatted() }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $colors[$pkg->status->value] ?? '' }}">
                            {{ $labels[$pkg->status->value] ?? $pkg->status->label() }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <a href="{{ route('travel-agency.packages.show', $pkg) }}" class="text-primary-700 text-xs hover:underline">{{ __('travel.dashboard.view') }}</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400 text-sm">{{ __('travel.dashboard.no_packages') }} <a href="{{ route('travel-agency.packages.create') }}" class="text-primary-700 hover:underline">{{ __('travel.dashboard.add_first_package') }}</a></td></tr>
                @endforelse
            </tbody>
        </table></div>
    </div>
</div>
@endsection
