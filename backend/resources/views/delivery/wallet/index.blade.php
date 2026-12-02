@extends('layouts.delivery')

@section('title', __('delivery.wallet.title'))

@section('content')

    @if(session('success'))
        <div class="mb-4 rounded-xl bg-green-50 border border-green-200 px-4 py-3 text-green-700 text-sm">{{ session('success') }}</div>
    @endif

    {{-- Balance Card --}}
    <div class="mb-5 rounded-2xl bg-green-700 p-5 text-white">
        <p class="text-sm font-medium text-green-100 mb-1">{{ __('delivery.wallet.available_balance') }}</p>
        <p class="text-4xl font-extrabold tracking-tight tabular" dir="ltr">{{ number_format($wallet->balance, 2) }} <span class="text-base font-semibold text-green-100">{{ $wallet->currency }}</span></p>
        @if($wallet->pending_balance > 0)
            <p class="text-sm text-amber-100 mt-2">{{ number_format($wallet->pending_balance, 2) }} {{ $wallet->currency }} {{ __('delivery.wallet.pending_withdrawal') }}</p>
        @endif
        @if($wallet->is_frozen)
            <div class="mt-3 inline-flex items-center gap-1.5 bg-white text-red-700 text-xs font-semibold px-3 py-1 rounded-full">{{ __('delivery.wallet.wallet_frozen') }}</div>
        @endif
    </div>

    {{-- Withdraw --}}
    @unless($wallet->is_frozen)
    <div class="mb-5 d-card">
        <h2 class="text-base font-bold text-gray-900 mb-4">{{ __('delivery.wallet.request_withdrawal') }}</h2>
        <form method="POST" action="{{ route('delivery.wallet.withdraw') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('delivery.wallet.amount') }} ({{ $wallet->currency }})</label>
                <input type="number" name="amount" min="1" step="0.01" required max="{{ $wallet->balance }}"
                       class="d-input" placeholder="0">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('delivery.wallet.bank_name') }}</label>
                <input type="text" name="bank_name" required maxlength="150"
                       class="d-input">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('delivery.wallet.bank_iban') }}</label>
                <input type="text" name="bank_iban" required maxlength="50"
                       class="d-input font-mono">
            </div>
            <button type="submit" class="btn-action btn-yellow text-base" style="min-height: 52px;">
                {{ __('delivery.wallet.request_withdrawal') }}
            </button>
        </form>
    </div>
    @endunless

    {{-- Withdrawal History --}}
    @if($withdrawalRequests->isNotEmpty())
    <h2 class="d-section-title mb-3">{{ __('delivery.wallet.withdrawal_requests') }}</h2>
    <div class="mb-5 space-y-2">
        @foreach($withdrawalRequests as $wr)
            @php $colors = ['pending'=>'text-amber-700','approved'=>'text-blue-700','processed'=>'text-green-700','rejected'=>'text-red-700']; @endphp
            <div class="d-card flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-gray-900 tabular">{{ number_format($wr->amount, 2) }} {{ $wr->currency }}</p>
                    <p class="text-xs text-gray-500">{{ $wr->bank_name }} · {{ $wr->created_at->format('d M Y') }}</p>
                </div>
                <span class="text-xs font-bold {{ $colors[$wr->status->value] ?? 'text-gray-500' }}">{{ __('delivery.wallet.status_' . $wr->status->value) }}</span>
            </div>
        @endforeach
    </div>
    @endif

    {{-- Transaction History --}}
    <h2 class="d-section-title mb-3">{{ __('delivery.wallet.transactions') }}</h2>
    <div class="mb-5 space-y-2">
        @forelse($transactions as $tx)
            <div class="d-card flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-900">{{ $tx->description }}</p>
                    <p class="text-xs text-gray-500">{{ str_replace('_',' ', $tx->source_type) }} · {{ $tx->created_at->format('d M H:i') }}</p>
                </div>
                <p class="shrink-0 ps-3 text-sm font-bold tabular {{ $tx->type === \App\Enums\WalletTransactionType::Credit ? 'text-green-600' : 'text-red-600' }}">
                    {{ $tx->type === \App\Enums\WalletTransactionType::Credit ? '+' : '−' }}{{ number_format($tx->amount, 2) }}
                </p>
            </div>
        @empty
            <div class="d-card text-center py-8 text-sm text-gray-500">{{ __('delivery.wallet.no_transactions_yet') }}</div>
        @endforelse
        @if($transactions->hasPages())
            <div class="py-3">{{ $transactions->links() }}</div>
        @endif
    </div>

@endsection
