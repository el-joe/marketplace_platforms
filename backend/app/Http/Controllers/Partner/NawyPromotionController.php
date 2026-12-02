<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\PlatformPromoLink;
use App\Models\PlatformPromotionFeeRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * M2-20: read-only list of the Nawy promotion links that promote this vendor (transparency), with clicks, orders,
 * sales and the promotion fee paid, plus the fee rules of the vendor's country.
 */
class NawyPromotionController extends Controller
{
    public function index(): View
    {
        $vendor = Auth::guard('vendor')->user()->vendor;

        $links = PlatformPromoLink::query()
            ->where('vendor_id', $vendor->id)
            ->with(['country:id,currency_code', 'listing.productVariant.product:id,name_en,name_ar', 'vendor:id,name,store_name'])
            ->withCount('clicks')
            ->latest()
            ->get();

        $stats = OrderItem::query()
            ->whereIn('platform_promo_link_id', $links->pluck('id'))
            ->selectRaw('platform_promo_link_id, count(distinct order_id) as orders, sum(line_subtotal) as sales, sum(platform_promotion_fee) as fee')
            ->groupBy('platform_promo_link_id')
            ->get()
            ->keyBy('platform_promo_link_id');

        $feeRules = PlatformPromotionFeeRule::query()
            ->where('country_id', $vendor->country_id)
            ->where('is_active', true)
            ->with('category:id,name_en,name_ar')
            ->get();

        return view('partner.nawy-promotions.index', compact('links', 'stats', 'feeRules', 'vendor'));
    }
}
