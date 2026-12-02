<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\Store;
use App\Models\StoreSale;
use App\Models\Warehouse;
use App\Services\ActivityLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * M1-02: Admin → In-store → Stores. Nawy branches (vendor shops later), each linked to a stock warehouse so
 * in-store sales come out of the same inventory the website sells.
 */
class StoreController extends Controller
{
    public function __construct(private readonly ActivityLoggerService $activity) {}

    public function index(Request $request): View
    {
        $stores = Store::with(['country', 'warehouse'])
            ->withCount('staff')
            ->when($request->query('country_id'), fn ($q, $id) => $q->where('country_id', $id))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name_en', 'like', "%{$term}%")->orWhere('name_ar', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->orderBy('name_en')
            ->paginate(25)
            ->withQueryString();

        $todaySales = StoreSale::whereIn('store_id', $stores->pluck('id'))
            ->whereDate('created_at', now()->toDateString())
            ->where('status', '!=', StoreSale::STATUS_VOIDED)
            ->selectRaw('store_id, COUNT(*) AS c, SUM(total) AS t')
            ->groupBy('store_id')->get()->keyBy('store_id');

        return view('admin.stores.index', [
            'stores' => $stores,
            'todaySales' => $todaySales,
            'countries' => Country::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'canManage' => (bool) auth('admin')->user()?->can('stores.manage'),
        ]);
    }

    public function create(): View
    {
        return view('admin.stores.form', $this->formData(new Store(['is_active' => true])));
    }

    public function store(Request $request): RedirectResponse
    {
        $store = Store::create($this->validated($request));
        $this->activity->log('store_created', $store, auth('admin')->user(), ['code' => $store->code], 'pos', 'store_created');

        return redirect()->route('admin.stores.index')->with('success', __('loyalty.admin.stores.saved'));
    }

    public function edit(Store $store): View
    {
        return view('admin.stores.form', $this->formData($store));
    }

    public function update(Request $request, Store $store): RedirectResponse
    {
        $store->update($this->validated($request, $store));
        $this->activity->log('store_updated', $store, auth('admin')->user(), ['code' => $store->code], 'pos', 'store_updated');

        return redirect()->route('admin.stores.index')->with('success', __('loyalty.admin.stores.saved'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Store $store = null): array
    {
        $data = $request->validate([
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('stores', 'code')->ignore($store?->id)],
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'city_id' => ['nullable', 'uuid', 'exists:cities,id'],
            'address_text' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:30'],
            'warehouse_id' => ['nullable', 'uuid', 'exists:warehouses,id'],
            'timezone' => ['nullable', 'timezone'],
            'receipt_header_en' => ['nullable', 'string', 'max:500'],
            'receipt_header_ar' => ['nullable', 'string', 'max:500'],
            'receipt_footer_en' => ['nullable', 'string', 'max:500'],
            'receipt_footer_ar' => ['nullable', 'string', 'max:500'],
            'tax_registration_no' => ['nullable', 'string', 'max:50'],
        ]);
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active');

        if (! empty($data['warehouse_id']) && Warehouse::whereKey($data['warehouse_id'])->value('country_id') !== $data['country_id']) {
            throw ValidationException::withMessages(['warehouse_id' => __('loyalty.admin.stores.warehouse_country')]);
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function formData(Store $store): array
    {
        return [
            'store' => $store,
            'countries' => Country::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']),
            'cities' => City::where('is_active', true)->orderBy('name_en')->get(['id', 'country_id', 'name_en', 'name_ar']),
            'warehouses' => Warehouse::where('is_active', true)->whereIn('type', ['platform_fbn', 'third_party'])->orderBy('name')->get(['id', 'name', 'code', 'country_id']),
        ];
    }
}
