@extends('layouts.marketer')
@section('title', __('marketer_challenges.marketer.title'))
@section('page-title', __('marketer_challenges.marketer.title'))

@section('content')
<div class="space-y-4" data-marketer-challenges>
    <p class="text-sm text-gray-600">{{ __('marketer_challenges.marketer.intro') }}</p>

    @forelse($progress as $item)
        @php $challenge = $item['challenge']; @endphp
        <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-3" data-challenge-card>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-bold text-gray-900">{{ localized($challenge, 'name') }}</h3>
                <span class="text-xs text-gray-500">{{ $challenge->starts_at->toDateString() }} → {{ $challenge->ends_at->toDateString() }} · {{ __('marketer_challenges.phases.'.$challenge->phase()) }}</span>
            </div>
            @if(localized($challenge, 'description'))<p class="text-sm text-gray-600">{{ localized($challenge, 'description') }}</p>@endif

            <div class="text-xs text-gray-500">
                @foreach($challenge->tiers->groupBy(fn ($t) => $t->category_id ?? '_default') as $bucket => $tiers)
                    <div>{{ $bucket === '_default' ? __('marketer_challenges.admin.default_tiers') : ($tiers->first()->category ? localized($tiers->first()->category) : '') }}:
                        @foreach($tiers as $tier)
                            <span class="me-2">{{ $tier->from_units }}–{{ $tier->to_units ?? '∞' }}: {{ $tier->commission_rate_pct !== null ? (float) $tier->commission_rate_pct.'%' : '' }}{{ $tier->per_unit_bonus_amount ? ' +'.\App\Support\Money::format($tier->per_unit_bonus_amount).'/'.__('marketer_challenges.marketer.unit') : '' }}{{ $tier->fixed_bonus_amount ? ' + '.\App\Support\Money::format($tier->fixed_bonus_amount) : '' }}{{ $tier->homepage_feature_days ? ' ★' : '' }}</span>
                        @endforeach
                    </div>
                @endforeach
            </div>

            @forelse($item['buckets'] as $bucket)
                @php
                    $next = $bucket['next_tier'];
                    $pct = $next ? min(100, (int) round($bucket['units'] / max(1, $next->from_units) * 100)) : 100;
                @endphp
                <div class="rounded-lg bg-gray-50 p-3">
                    <div class="flex justify-between text-sm">
                        <span class="font-medium">{{ $bucket['category_id'] ? ($categoryNames[$bucket['category_id']] ?? '') : __('marketer_challenges.admin.default_tiers') }}</span>
                        <span>{{ __('marketer_challenges.marketer.units', ['count' => $bucket['units']]) }}</span>
                    </div>
                    <div class="mt-2 h-2 rounded bg-gray-200"><div class="h-2 rounded bg-yellow-400" style="width: {{ $pct }}%"></div></div>
                    <div class="mt-1 flex justify-between text-xs text-gray-600">
                        <span>{{ $next ? __('marketer_challenges.marketer.to_next', ['count' => $next->from_units - $bucket['units']]) : __('marketer_challenges.marketer.top_tier') }}</span>
                        <span>{{ __('marketer_challenges.marketer.estimate', ['amount' => \App\Support\Money::format($bucket['total']), 'currency' => $challenge->currency]) }}</span>
                    </div>
                </div>
            @empty
                <p class="text-xs text-gray-500">{{ __('marketer_challenges.marketer.no_sales_yet') }}</p>
            @endforelse
        </div>
    @empty
        <div class="bg-white rounded-xl border border-gray-200 p-8 text-center text-gray-500">{{ __('marketer_challenges.marketer.empty') }}</div>
    @endforelse

    @if($awards->isNotEmpty())
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <h3 class="font-semibold text-gray-800 mb-2">{{ __('marketer_challenges.marketer.awards') }}</h3>
            <ul class="divide-y text-sm">
                @foreach($awards as $award)
                    <li class="py-2 flex justify-between"><span>{{ localized($award->challenge, 'name') }} · {{ $award->category_id ? ($categoryNames[$award->category_id] ?? '') : '' }} · {{ $award->units_counted }}</span>
                        <span class="font-semibold text-green-700">{{ \App\Support\Money::format((float) $award->total_amount - (float) $award->clawed_back_amount) }} {{ $award->currency }}</span></li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
@endsection
