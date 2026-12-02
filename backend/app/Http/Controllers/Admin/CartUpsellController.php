<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminListing;
use App\Models\CartUpsellEvent;
use App\Models\CartUpsellItem;
use App\Models\CartUpsellSetting;
use App\Models\Country;
use App\Support\Bilingual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * M1-01: Marketing → Cart upsell (Nawy Options). Per country: on/off, title, max items, and the
 * ordered, scheduled list of admin listings shown in the cart strip, plus a small report
 * (adds from the strip, and orders/revenue of those listings by the customers who added them).
 */
class CartUpsellController extends Controller
{
    public function index(Request $request): View
    {
        $countries = Country::where('is_active', true)->orderBy(Bilingual::column('name'))->get(['id', 'name_en', 'name_ar', 'site_code', 'currency_code']);
        $country = $countries->firstWhere('id', $request->query('country')) ?? $countries->first();

        $setting = $country ? CartUpsellSetting::firstOrNew(['country_id' => $country->id], ['is_enabled' => true, 'max_items' => 12]) : null;

        $items = $country
            ? CartUpsellItem::where('country_id', $country->id)
                ->with(['adminListing' => fn ($q) => $q->with(['productVariant.product.images', 'warehouseInventories'])])
                ->orderBy('sort_order')
                ->get()
            : collect();

        return view('admin.cart-upsell.index', [
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => __('admin.cart_upsell.title')],
            ],
            'countries' => $countries,
            'country' => $country,
            'setting' => $setting,
            'items' => $items,
            'stats' => $country ? $this->stats($country, $items) : collect(),
            'canManage' => (bool) auth('admin')->user()?->can('cart_upsell.manage'),
        ]);
    }

    public function saveSettings(Request $request, string $country): RedirectResponse
    {
        $countryModel = Country::findOrFail($country);

        $data = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'title_en' => ['nullable', 'string', 'max:120'],
            'title_ar' => ['nullable', 'string', 'max:120'],
            'subtitle_en' => ['nullable', 'string', 'max:200'],
            'subtitle_ar' => ['nullable', 'string', 'max:200'],
            'max_items' => ['required', 'integer', 'min:1', 'max:24'],
        ]);

        CartUpsellSetting::updateOrCreate(['country_id' => $countryModel->id], [
            ...$data,
            'is_enabled' => $request->boolean('is_enabled'),
            'updated_by_admin_id' => auth('admin')->id(),
        ]);

        return redirect()->route('admin.cart-upsell.index', ['country' => $countryModel->id])
            ->with('success', __('admin.cart_upsell.settings_saved'));
    }

    public function storeItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'uuid', Rule::exists('countries', 'id')],
            'admin_listing_id' => ['required', 'uuid', Rule::exists('admin_listings', 'id')->where('country_id', $request->input('country_id'))->whereNull('deleted_at')],
        ]);

        $item = CartUpsellItem::firstOrCreate(
            ['country_id' => $data['country_id'], 'admin_listing_id' => $data['admin_listing_id']],
            [
                'sort_order' => (int) CartUpsellItem::where('country_id', $data['country_id'])->max('sort_order') + 1,
                'is_active' => true,
                'created_by_admin_id' => auth('admin')->id(),
            ],
        );

        return response()->json(['success' => true, 'message' => __('admin.cart_upsell.item_added'), 'id' => $item->id]);
    }

    public function updateItem(Request $request, CartUpsellItem $item): JsonResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'badge_en' => ['nullable', 'string', 'max:40'],
            'badge_ar' => ['nullable', 'string', 'max:40'],
        ]);

        // Date inputs arrive already converted to UTC (ConvertAdminDateTimeInputs middleware).
        $item->update($data);

        return response()->json(['success' => true, 'message' => __('admin.cart_upsell.item_saved')]);
    }

    public function destroyItem(CartUpsellItem $item): JsonResponse
    {
        $item->delete();

        return response()->json(['success' => true, 'message' => __('admin.cart_upsell.item_removed')]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'uuid', Rule::exists('countries', 'id')],
            'ids' => ['required', 'array'],
            'ids.*' => ['uuid'],
        ]);

        DB::transaction(function () use ($data) {
            foreach (array_values($data['ids']) as $position => $id) {
                CartUpsellItem::where('country_id', $data['country_id'])->whereKey($id)->update(['sort_order' => $position, 'updated_at' => now()]);
            }
        });
        CartUpsellItem::flushCache($data['country_id']);

        return response()->json(['success' => true, 'message' => __('admin.cart_upsell.order_saved')]);
    }

    /**
     * Async picker: the country's admin listings (Nawy Options) by product name or SKU.
     */
    public function searchListings(Request $request): JsonResponse
    {
        $request->validate(['country_id' => ['required', 'uuid']]);
        $term = trim((string) $request->input('q', ''));

        $listings = AdminListing::query()
            ->join('product_variants as pv', 'pv.id', '=', 'admin_listings.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->whereNull('admin_listings.deleted_at')
            ->where('admin_listings.country_id', $request->input('country_id'))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => Bilingual::whereLike($w, 'p.name', $term)->orWhere('pv.sku', 'like', "%{$term}%")))
            ->orderBy(Bilingual::column('p.name'))
            ->limit(30)
            ->get(['admin_listings.id', 'admin_listings.price', 'admin_listings.currency', 'admin_listings.status', 'p.name_en', 'p.name_ar', 'pv.sku']);

        return response()->json([
            'results' => $listings->map(function ($listing) {
                $status = $listing->status instanceof \BackedEnum ? $listing->status->value : (string) $listing->status;

                return [
                    'id' => $listing->id,
                    'text' => localized($listing).' — '.$listing->sku.' · '.$listing->price.' '.$listing->currency.($status === 'active' ? '' : ' ('.$status.')'),
                ];
            })->values(),
        ]);
    }

    /**
     * Per listing: adds from the strip, and the orders (and revenue) in which a customer who
     * added it from the strip bought it afterwards. Guests are counted in adds only.
     *
     * @param  Collection<int, CartUpsellItem>  $items
     * @return Collection<string, array{adds: int, orders: int, revenue: float}>
     */
    private function stats(Country $country, Collection $items): Collection
    {
        $listingIds = $items->pluck('admin_listing_id')->all();
        if ($listingIds === []) {
            return collect();
        }

        $adds = CartUpsellEvent::where('country_id', $country->id)->whereIn('admin_listing_id', $listingIds)
            ->select('admin_listing_id', DB::raw('COUNT(*) as c'))->groupBy('admin_listing_id')->pluck('c', 'admin_listing_id');

        $orders = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereIn('oi.admin_listing_id', $listingIds)
            ->whereNotIn('o.status', ['cancelled', 'failed', 'pending_payment'])
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('cart_upsell_events as e')
                ->whereColumn('e.admin_listing_id', 'oi.admin_listing_id')
                ->whereColumn('e.customer_id', 'o.customer_id')
                ->whereColumn('e.created_at', '<=', 'o.created_at'))
            ->select('oi.admin_listing_id', DB::raw('COUNT(DISTINCT o.id) as orders'), DB::raw('SUM(oi.line_total) as revenue'))
            ->groupBy('oi.admin_listing_id')
            ->get()
            ->keyBy('admin_listing_id');

        return collect($listingIds)->mapWithKeys(fn ($id) => [$id => [
            'adds' => (int) ($adds[$id] ?? 0),
            'orders' => (int) ($orders[$id]->orders ?? 0),
            'revenue' => (float) ($orders[$id]->revenue ?? 0),
        ]]);
    }
}
