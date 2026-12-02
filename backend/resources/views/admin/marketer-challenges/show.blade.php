@extends('layouts.admin')

@section('title', localized($challenge, 'name'))

@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <a href="{{ route('admin.marketer-challenges.index') }}" class="text-sm text-gray-500">&larr; {{ __('marketer_challenges.nav') }}</a>
        <h1 class="mt-1 text-xl font-semibold text-gray-900">{{ localized($challenge, 'name') }}</h1>
        <p class="text-sm text-gray-500">{{ localized($challenge->country) }} · {{ $challenge->starts_at->toDateString() }} → {{ $challenge->ends_at->toDateString() }} · {{ __('marketer_challenges.phases.'.$challenge->phase()) }}
            @if($challenge->settle_after_at) · {{ __('marketer_challenges.admin.settles_on', ['date' => $challenge->settle_after_at->toDateString()]) }}@endif</p>
    </div>
    <div class="flex gap-2">
        @if($canManage && $challenge->status === 'draft')
            <form method="POST" action="{{ route('admin.marketer-challenges.activate', $challenge) }}">@csrf<button class="btn btn-primary btn-sm" data-activate>{{ __('marketer_challenges.admin.activate') }}</button></form>
        @endif
        @if($canSettle && $challenge->status === 'active' && $challenge->ends_at->isPast())
            <form method="POST" action="{{ route('admin.marketer-challenges.settle', $challenge) }}" onsubmit="return confirm(@js(__('marketer_challenges.admin.settle_confirm')))">@csrf<button class="btn btn-primary btn-sm">{{ __('marketer_challenges.admin.settle') }}</button></form>
        @endif
        @if($canManage && in_array($challenge->status, ['draft', 'active'], true))
            <form method="POST" action="{{ route('admin.marketer-challenges.cancel', $challenge) }}" onsubmit="return confirm(@js(__('marketer_challenges.admin.cancel_confirm')))">@csrf<button class="btn btn-secondary btn-sm">{{ __('marketer_challenges.admin.cancel') }}</button></form>
        @endif
    </div>
</div>

@if(session('success'))<div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>@endif
@if($errors->any())
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"><ul class="list-disc ps-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="space-y-6">
    @if($challenge->status === 'active')
        <x-card :title="__('marketer_challenges.admin.preview_title')">
            <p class="text-xs text-gray-500 mb-3">{{ __('marketer_challenges.admin.preview_help') }}</p>
            <div class="table-responsive">
                <table class="min-w-full text-sm divide-y divide-gray-200" data-challenge-preview>
                    <thead class="bg-gray-50"><tr>
                        @foreach(['marketer', 'section', 'units', 'tier', 'uplift', 'per_unit', 'fixed', 'total'] as $col)
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketer_challenges.admin.preview_cols.'.$col) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse(collect($preview)->sortByDesc('units') as $row)
                            <tr>
                                <td class="px-3 py-2">{{ $marketers[$row['marketer_id']] ?? $row['marketer_id'] }}</td>
                                <td class="px-3 py-2">{{ $row['category_id'] ? ($sections[$row['category_id']] ?? '') : __('marketer_challenges.admin.default_tiers') }}</td>
                                <td class="px-3 py-2">{{ $row['units'] }}</td>
                                <td class="px-3 py-2">{{ $row['tier'] ? $row['tier']->from_units.'–'.($row['tier']->to_units ?? '∞') : '—' }}</td>
                                <td class="px-3 py-2">{{ \App\Support\Money::format($row['uplift']) }}</td>
                                <td class="px-3 py-2">{{ \App\Support\Money::format($row['per_unit']) }}</td>
                                <td class="px-3 py-2">{{ \App\Support\Money::format($row['fixed']) }}</td>
                                <td class="px-3 py-2 font-semibold">{{ \App\Support\Money::format($row['total']) }} {{ $challenge->currency }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-3 py-4 text-center text-xs text-gray-500">{{ __('marketer_challenges.admin.no_sales') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif

    @if($challenge->awards->isNotEmpty())
        <x-card :title="__('marketer_challenges.admin.awards_title')">
            <table class="min-w-full text-sm divide-y divide-gray-200">
                <thead class="bg-gray-50"><tr>
                    @foreach(['marketer', 'section', 'units', 'total', 'clawed_back'] as $col)
                        <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketer_challenges.admin.preview_cols.'.$col) }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($challenge->awards as $award)
                        <tr>
                            <td class="px-3 py-2">{{ $award->marketer?->name }}</td>
                            <td class="px-3 py-2">{{ $award->category_id ? ($sections[$award->category_id] ?? '') : __('marketer_challenges.admin.default_tiers') }}</td>
                            <td class="px-3 py-2">{{ $award->units_counted }}</td>
                            <td class="px-3 py-2">{{ \App\Support\Money::format($award->total_amount) }} {{ $award->currency }}</td>
                            <td class="px-3 py-2">{{ \App\Support\Money::format($award->clawed_back_amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    @endif

    @if($canManage && in_array($challenge->status, ['draft', 'active'], true))
        <x-card :title="__('marketer_challenges.admin.edit_title')">
            <form method="POST" action="{{ route('admin.marketer-challenges.update', $challenge) }}" class="space-y-4">
                @csrf @method('PUT')
                @if($challenge->status === 'draft')
                    @include('admin.marketer-challenges._form', ['challenge' => $challenge, 'countries' => collect()])
                @else
                    <p class="text-xs text-gray-500">{{ __('marketer_challenges.admin.locked_help') }}</p>
                    <div class="grid gap-3 md:grid-cols-3 text-sm">
                        <input type="text" name="name_ar" value="{{ $challenge->name_ar }}" class="form-input" required>
                        <input type="text" name="name_en" value="{{ $challenge->name_en }}" class="form-input" required dir="ltr">
                        <input type="date" name="ends_at" value="{{ $challenge->ends_at->toDateString() }}" class="form-input" required>
                    </div>
                @endif
                <button class="btn btn-primary btn-sm">{{ __('common.save') }}</button>
            </form>
        </x-card>
    @endif

    <x-card :title="__('marketer_challenges.admin.fields.tiers')">
        <table class="min-w-full text-sm divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr>
                @foreach(['section', 'from', 'to', 'rate', 'per_unit', 'fixed', 'feature_days'] as $col)
                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketer_challenges.admin.tier_cols.'.$col) }}</th>
                @endforeach
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($challenge->tiers as $tier)
                    <tr>
                        <td class="px-3 py-2">{{ $tier->category_id ? ($sections[$tier->category_id] ?? '') : __('marketer_challenges.admin.default_tiers') }}</td>
                        <td class="px-3 py-2">{{ $tier->from_units }}</td>
                        <td class="px-3 py-2">{{ $tier->to_units ?? '∞' }}</td>
                        <td class="px-3 py-2">{{ $tier->commission_rate_pct !== null ? (float) $tier->commission_rate_pct.'%' : '—' }}</td>
                        <td class="px-3 py-2">{{ $tier->per_unit_bonus_amount !== null ? \App\Support\Money::format($tier->per_unit_bonus_amount) : '—' }}</td>
                        <td class="px-3 py-2">{{ $tier->fixed_bonus_amount !== null ? \App\Support\Money::format($tier->fixed_bonus_amount) : '—' }}</td>
                        <td class="px-3 py-2">{{ $tier->homepage_feature_days ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
</div>
@endsection
