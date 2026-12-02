@extends('layouts.marketer')

@section('title', __('marketer.inventory_ui.out_title'))
@section('page-title', __('marketer.inventory_ui.out_title'))

@section('content')

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <p class="text-sm text-gray-500">{{ __('marketer.static_text.marketer_inventory_out_of_stock.products_with_no_sellable_stock_left') }}</p>
        <div class="flex gap-2">
            <a href="{{ route('marketer.inventory.low-stock') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 transition-colors">
                {{ __('marketer.static_text.marketer_inventory_out_of_stock.low_stock') }}
            </a>
            <a href="{{ route('marketer.inventory.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 transition-colors">
                {{ __('marketer.static_text.marketer_inventory_out_of_stock.back_to_inventory') }}
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">

        @if($rows->isEmpty())
            <div class="py-16 text-center">
                <div class="text-4xl mb-3">🎉</div>
                <h3 class="font-semibold text-gray-800 mb-1">{{ __('marketer.static_text.marketer_inventory_out_of_stock.no_out_of_stock_products') }}</h3>
                <p class="text-sm text-gray-400">{{ __('marketer.static_text.marketer_inventory_out_of_stock.all_your_products_are_in_stock') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr class="text-xs text-gray-500 uppercase">
                            <th class="text-start py-3 px-5 font-medium">{{ __('marketer.static_text.marketer_inventory_out_of_stock.product') }}</th>
                            <th class="text-start py-3 px-4 font-medium">{{ __('marketer.static_text.marketer_inventory_out_of_stock.variant') }}</th>
                            <th class="text-start py-3 px-4 font-medium">{{ __('marketer.static_text.marketer_inventory_out_of_stock.warehouse') }}</th>
                            <th class="py-3 px-4 text-center font-medium">{{ __('marketer.static_text.marketer_inventory_out_of_stock.in_warehouse') }}</th>
                            <th class="py-3 px-4 text-center font-medium">{{ __('marketer.static_text.marketer_inventory_out_of_stock.reserved') }}</th>
                            <th class="py-3 px-4 text-center font-medium">{{ __('marketer.static_text.marketer_inventory_out_of_stock.available') }}</th>
                            <th class="py-3 px-4 text-center font-medium">{{ __('marketer.static_text.marketer_inventory_out_of_stock.listing_status') }}</th>
                            <th class="py-3 px-4"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($rows as $row)
                            @php
                                $available = $row->quantity_on_hand - $row->quantity_reserved;
                                $sv = $row->listing_status instanceof \BackedEnum ? $row->listing_status->value : (string) $row->listing_status;
                                $statusMap = [
                                    'active'         => ['bg-green-100 text-green-700', __('marketer.listing_status.active')],
                                    'paused'         => ['bg-gray-100 text-gray-600',   __('marketer.listing_status.paused')],
                                    'pending_review' => ['bg-yellow-100 text-yellow-700',__('marketer.listing_status.pending_review')],
                                    'out_of_stock'   => ['bg-red-100 text-red-700',     __('marketer.listing_status.out_of_stock')],
                                    'rejected'       => ['bg-red-100 text-red-700',     __('marketer.listing_status.rejected')],
                                    'draft'          => ['bg-gray-100 text-gray-500',   __('marketer.listing_status.draft')],
                                ];
                                [$statusCls, $statusLabel] = $statusMap[$sv] ?? ['bg-gray-100 text-gray-500', $sv];
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="py-3 px-5">
                                    <p class="font-medium text-gray-800 leading-tight">{{ $row->name_ar ?: $row->name_en }}</p>
                                    @if($row->name_ar && $row->name_en)
                                        <p class="text-xs text-gray-400">{{ $row->name_en }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <p class="text-gray-700 text-xs">{{ $row->variant_name ?: __('marketer.default_variant') }}</p>
                                    <p class="font-mono text-gray-400 text-xs">{{ $row->sku }}</p>
                                </td>
                                <td class="py-3 px-4 text-gray-600 text-xs">{{ $row->warehouse_name }}</td>
                                <td class="py-3 px-4 text-center font-medium text-gray-600">{{ $row->quantity_on_hand }}</td>
                                <td class="py-3 px-4 text-center text-gray-500">{{ $row->quantity_reserved }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="font-bold text-red-600">{{ $available }}</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $statusCls }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-start">
                                    <a href="{{ route('marketer.listings.show', $row->listing_id) }}"
                                       class="text-xs text-primary-700 hover:underline whitespace-nowrap">{{ __('marketer.static_text.marketer_inventory_out_of_stock.view_listing') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($rows->hasPages())
                <div class="px-5 py-4 border-t border-gray-100">
                    {{ $rows->links() }}
                </div>
            @endif
        @endif
    </div>

@endsection
