<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\WarrantyPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * M2-23: read-only list of extended-warranty plans customers bought on this
 * vendor's products (scoped through order_items.vendor_id).
 */
class WarrantyPurchaseController extends Controller
{
    public const STATUSES = ['pending', 'active', 'expired', 'cancelled'];

    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $vendorId = Auth::guard('vendor')->user()->vendor_id;

        $baseQuery = WarrantyPurchase::query()
            ->whereHas('orderItem', fn ($q) => $q->where('vendor_id', $vendorId));

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $purchases = $baseQuery
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->input('search');
                $q->whereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"));
            })
            ->with([
                'customer:id,name',
                'order:id,order_number',
                'orderItem:id,sku,product_snapshot',
                'product:id,name_en,name_ar',
            ])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('partner.warranty-purchases.index', [
            'purchases' => $purchases,
            'statusCounts' => $statusCounts,
            'statuses' => self::STATUSES,
        ]);
    }
}
