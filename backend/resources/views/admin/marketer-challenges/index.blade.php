@extends('layouts.admin')

@section('title', __('marketer_challenges.nav'))

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-semibold text-gray-900">{{ __('marketer_challenges.admin.title') }}</h1>
    <p class="mt-1 text-sm text-gray-500">{{ __('marketer_challenges.admin.subtitle') }}</p>
</div>

@if($errors->any())
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"><ul class="list-disc ps-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="space-y-6" data-challenges-admin>
    <x-card :title="__('marketer_challenges.admin.list_title')">
        <div class="table-responsive">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50"><tr>
                    @foreach(['name', 'country', 'period', 'phase', 'awards'] as $col)
                        <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketer_challenges.admin.cols.'.$col) }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($challenges as $challenge)
                        <tr>
                            <td class="px-3 py-2"><a href="{{ route('admin.marketer-challenges.show', $challenge) }}" class="font-medium text-primary-700 hover:underline">{{ localized($challenge, 'name') }}</a></td>
                            <td class="px-3 py-2">{{ localized($challenge->country) }} ({{ $challenge->currency }})</td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ $challenge->starts_at->toDateString() }} → {{ $challenge->ends_at->toDateString() }}</td>
                            <td class="px-3 py-2">{{ __('marketer_challenges.phases.'.$challenge->phase()) }}</td>
                            <td class="px-3 py-2">{{ $challenge->awards_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">{{ __('marketer_challenges.admin.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $challenges->links() }}</div>
    </x-card>

    @if($canManage)
        <x-card :title="__('marketer_challenges.admin.create_title')">
            <form method="POST" action="{{ route('admin.marketer-challenges.store') }}" class="space-y-4" data-create-challenge>
                @csrf
                @include('admin.marketer-challenges._form', ['challenge' => null])
                <button class="btn btn-primary btn-sm">{{ __('marketer_challenges.admin.save_draft') }}</button>
            </form>
        </x-card>
    @endif

    <x-card :title="__('marketer_challenges.admin.featured_title')">
        <p class="text-xs text-gray-500 mb-3">{{ __('marketer_challenges.admin.featured_help') }}</p>
        <ul class="divide-y text-sm">
            @forelse($featured as $row)
                <li class="py-2 flex items-center justify-between">
                    <span>{{ $row->marketer?->name }} · {{ __('marketer_challenges.admin.featured_until', ['date' => $row->ends_at->toDateString()]) }} · {{ $row->source_type }}</span>
                    @if($canManage)
                        <form method="POST" action="{{ route('admin.marketer-challenges.featured.destroy', $row) }}">@csrf @method('DELETE')<button class="text-xs text-red-600">{{ __('marketer_challenges.admin.unfeature') }}</button></form>
                    @endif
                </li>
            @empty
                <li class="py-2 text-xs text-gray-500">{{ __('marketer_challenges.admin.no_featured') }}</li>
            @endforelse
        </ul>
        @if($canManage)
            <form method="POST" action="{{ route('admin.marketer-challenges.featured.store') }}" class="mt-3 flex flex-wrap gap-2 text-sm items-end">
                @csrf
                <input type="text" name="marketer_email" placeholder="{{ __('marketer_challenges.admin.marketer_email') }}" class="form-input" required>
                <input type="number" name="days" min="1" max="365" value="7" class="form-input w-24" required>
                <button class="btn btn-secondary btn-sm">{{ __('marketer_challenges.admin.feature') }}</button>
            </form>
        @endif
    </x-card>
</div>
@endsection
