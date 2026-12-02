<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\OrderItem;
use App\Models\PlatformPromoLink;
use App\Models\PlatformPromotionFeeRule;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Services\ProductLink\PlatformPromoLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * M2-20: Admin → Nawy promotion links. Nawy promotes a vendor's store or one listing with a tracked link / QR code;
 * sales it brings pay the platform promotion fee of the line's section (country x section rule, default 0).
 * Client defaults (Q14): a percentage set by the admin, always paid by the vendor (deducted from the payout); a
 * vendor cannot opt out.
 */
class PlatformPromoLinkController extends Controller
{
    public function __construct(private readonly PlatformPromoLinkService $links) {}

    public function index(Request $request): View
    {
        $links = PlatformPromoLink::query()
            ->with(['country:id,name_en,name_ar,currency_code', 'vendor:id,name,store_name', 'listing.productVariant.product:id,name_en,name_ar', 'createdBy:id,name'])
            ->withCount('clicks')
            ->when($request->filled('country_id'), fn ($q) => $q->where('country_id', $request->query('country_id')))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $stats = $this->statsFor($links->getCollection()->pluck('id'));
        $countries = Country::query()->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']);
        $feeRules = PlatformPromotionFeeRule::query()->whereIn('country_id', $countries->pluck('id'))->get()->groupBy('country_id');

        return view('admin.platform-promo-links.index', [
            'links' => $links,
            'stats' => $stats,
            'countries' => $countries,
            'feeRules' => $feeRules,
            'sections' => $this->sectionOptions(),
            'service' => $this->links,
            'tab' => in_array($request->query('tab'), ['links', 'fees'], true) ? $request->query('tab') : 'links',
            'canManage' => (bool) auth('admin')->user()?->can('platform_promo_links.manage'),
            'canManageFees' => (bool) auth('admin')->user()?->can('platform_promotion_fees.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // The form has one picker per subject type; the listing picker posts subject_listing_id.
        if ($request->input('subject_type') === PlatformPromoLink::SUBJECT_LISTING) {
            $request->merge(['subject_id' => $request->input('subject_listing_id')]);
        }

        $validated = $request->validate([
            'subject_type' => ['required', Rule::in([PlatformPromoLink::SUBJECT_VENDOR, PlatformPromoLink::SUBJECT_LISTING])],
            'subject_id' => ['required', 'uuid', $request->input('subject_type') === PlatformPromoLink::SUBJECT_LISTING ? 'exists:vendor_listings,id' : 'exists:vendors,id'],
            'label' => ['required', 'string', 'max:150'],
            'channel' => ['required', Rule::in(PlatformPromoLink::CHANNELS)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);

        $link = $this->links->create($validated, auth('admin')->user());

        return redirect()->route('admin.platform-promo-links.show', $link)->with('success', __('platform_promo.admin.created'));
    }

    public function show(PlatformPromoLink $platformPromoLink): View
    {
        $platformPromoLink->load(['country', 'vendor', 'listing.productVariant.product', 'createdBy']);
        $stats = $this->statsFor(collect([$platformPromoLink->id]))->get($platformPromoLink->id, []);

        $items = OrderItem::query()
            ->where('platform_promo_link_id', $platformPromoLink->id)
            ->with(['order:id,order_number,currency,created_at,status', 'productVariant.product:id,name_en,name_ar'])
            ->latest()
            ->limit(50)
            ->get();

        $clicksByChannel = $platformPromoLink->clicks()->selectRaw('channel, count(*) as total')->groupBy('channel')->pluck('total', 'channel');

        return view('admin.platform-promo-links.show', [
            'link' => $platformPromoLink,
            'stats' => $stats,
            'items' => $items,
            'clicksByChannel' => $clicksByChannel,
            'url' => $this->links->urlFor($platformPromoLink),
            'qrUrl' => $platformPromoLink->qr_code_path ? Storage::disk('public')->url($platformPromoLink->qr_code_path) : null,
            'canManage' => (bool) auth('admin')->user()?->can('platform_promo_links.manage'),
        ]);
    }

    public function toggle(PlatformPromoLink $platformPromoLink): RedirectResponse
    {
        $platformPromoLink->update(['is_active' => ! $platformPromoLink->is_active]);

        return back()->with('success', __('platform_promo.admin.toggled'));
    }

    public function qr(PlatformPromoLink $platformPromoLink): StreamedResponse
    {
        abort_unless($platformPromoLink->qr_code_path && Storage::disk('public')->exists($platformPromoLink->qr_code_path), 404);

        return Storage::disk('public')->download($platformPromoLink->qr_code_path, 'nawy-promo-'.$platformPromoLink->token.'.png');
    }

    /** Async search for the create form: vendors (store links) or a vendor's listings (product links). */
    public function searchSubjects(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';

        if ($request->query('type') === PlatformPromoLink::SUBJECT_LISTING) {
            $results = VendorListing::query()
                ->with(['vendor:id,store_name,name', 'productVariant.product:id,name_en,name_ar'])
                ->where('status', 'active')
                ->when($q !== '', fn ($query) => $query->whereHas('productVariant.product', fn ($p) => $p->where('name_en', 'like', $like)->orWhere('name_ar', 'like', $like)))
                ->limit(20)
                ->get()
                ->map(fn (VendorListing $l) => ['id' => $l->id, 'text' => trim(localized($l->productVariant?->product, 'name').' — '.($l->vendor?->store_name ?? $l->vendor?->name).' ('.$l->currency.')')]);
        } else {
            $results = Vendor::query()
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('store_name', 'like', $like)->orWhere('name', 'like', $like)))
                ->orderBy('store_name')
                ->limit(20)
                ->get(['id', 'name', 'store_name'])
                ->map(fn (Vendor $v) => ['id' => $v->id, 'text' => $v->store_name ?: $v->name]);
        }

        return response()->json(['results' => $results->values()]);
    }

    /** Save the fee rule of a country default (no section) or of one section. */
    public function storeFeeRule(Request $request, Country $country): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'fee_type' => ['required', Rule::in(PlatformPromotionFeeRule::TYPES)],
            'fee_percent' => ['nullable', 'required_if:fee_type,percent,both', 'numeric', 'min:0', 'max:100', 'decimal:0,4'],
            'fee_fixed' => ['nullable', 'required_if:fee_type,fixed,both', 'numeric', 'min:0', 'max:999999999', 'decimal:0,4'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $type = $validated['fee_type'];
        PlatformPromotionFeeRule::updateOrCreate(
            ['country_id' => $country->id, 'category_type' => 'product', 'category_id' => $validated['category_id'] ?? null],
            [
                'fee_type' => $type,
                'fee_percent' => in_array($type, ['percent', 'both'], true) ? round((float) $validated['fee_percent'], 4) : 0,
                'fee_fixed' => in_array($type, ['fixed', 'both'], true) ? round((float) $validated['fee_fixed'], 4) : 0,
                'is_active' => $request->boolean('is_active'),
                'updated_by_admin_id' => auth('admin')->id(),
            ]
        );

        return redirect()->route('admin.platform-promo-links.index', ['tab' => 'fees'])->with('success', __('platform_promo.admin.fee_saved'));
    }

    public function destroyFeeRule(PlatformPromotionFeeRule $rule): RedirectResponse
    {
        $rule->delete();

        return redirect()->route('admin.platform-promo-links.index', ['tab' => 'fees'])->with('success', __('platform_promo.admin.fee_deleted'));
    }

    /**
     * Orders, units, sales and fee per link (each link lives in one country, so one currency).
     *
     * @param  Collection<int, string>  $ids
     * @return Collection<string, array{orders: int, units: int, sales: float, fee: float}>
     */
    private function statsFor(Collection $ids): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        return OrderItem::query()
            ->whereIn('platform_promo_link_id', $ids)
            ->selectRaw('platform_promo_link_id, count(distinct order_id) as orders, sum(quantity) as units, sum(line_subtotal) as sales, sum(platform_promotion_fee) as fee')
            ->groupBy('platform_promo_link_id')
            ->get()
            ->mapWithKeys(fn ($r) => [(string) $r->platform_promo_link_id => [
                'orders' => (int) $r->orders,
                'units' => (int) $r->units,
                'sales' => round((float) $r->sales, 2),
                'fee' => round((float) $r->fee, 2),
            ]]);
    }

    /** @return array<string, string> id => "Parent › Child" */
    private function sectionOptions(): array
    {
        $rows = Category::query()->get(['id', 'parent_id', 'name_en', 'name_ar'])->keyBy('id');
        $labels = [];
        foreach ($rows as $row) {
            $names = [];
            $current = $row;
            $guard = 0;
            while ($current && $guard++ < 8) {
                array_unshift($names, localized($current));
                $current = $current->parent_id ? $rows->get($current->parent_id) : null;
            }
            $labels[(string) $row->id] = implode(' › ', $names);
        }
        asort($labels);

        return $labels;
    }
}
