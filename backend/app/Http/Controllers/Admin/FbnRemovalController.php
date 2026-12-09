<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Country;
use App\Models\FbnRemovalFeeSetting;
use App\Models\FbnRemovalRequest;
use App\Services\ActivityLoggerService;
use App\Services\Fbn\FbnRemovalService;
use App\Services\Inventory\InsufficientStockException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin queue of vendor FBN removal (withdrawal) requests + the per-country removal fee settings. */
class FbnRemovalController extends Controller
{
    public function __construct(private readonly FbnRemovalService $removals) {}

    public function index(Request $request): View
    {
        $query = FbnRemovalRequest::query()
            ->with(['vendor:id,store_name', 'warehouse:id,name', 'vendorListing.productVariant.product', 'payout:id,payout_number'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(fn ($q) => $q->where('request_number', 'like', $term)
                ->orWhereHas('vendor', fn ($v) => $v->where('store_name', 'like', $term)));
        }

        return view('admin.fbn.removals.index', [
            'removals' => $query->paginate(25)->withQueryString(),
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => 'FBN'],
                ['label' => __('fbn_removal.admin.title')],
            ],
        ]);
    }

    public function approve(Request $request, FbnRemovalRequest $removal): RedirectResponse
    {
        $data = $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        return $this->run(fn () => $this->removals->approve($removal, $this->admin(), $data['admin_notes'] ?? null), 'approved');
    }

    public function reject(Request $request, FbnRemovalRequest $removal): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:3', 'max:1000']]);

        return $this->run(fn () => $this->removals->reject($removal, $this->admin(), $data['rejection_reason']), 'rejected');
    }

    public function complete(FbnRemovalRequest $removal): RedirectResponse
    {
        return $this->run(fn () => $this->removals->complete($removal, $this->admin()), 'completed');
    }

    public function settings(): View
    {
        return view('admin.fbn.removals.settings', [
            'countries' => Country::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']),
            'settings' => FbnRemovalFeeSetting::with('updatedByAdmin:id,name')->get()->keyBy('country_id'),
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => 'FBN'],
                ['label' => __('fbn_removal.admin.settings_title')],
            ],
        ]);
    }

    public function updateSettings(Request $request, Country $country, ActivityLoggerService $activity): RedirectResponse
    {
        $data = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'fee_basis' => ['required', Rule::in(FbnRemovalFeeSetting::BASES)],
            'fee_amount' => ['required', 'numeric', 'min:0', 'max:999999'],
            'min_fee' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]);

        $setting = FbnRemovalFeeSetting::firstOrNew(['country_id' => $country->id]);
        $before = $setting->exists ? $setting->only(['is_enabled', 'fee_basis', 'fee_amount', 'min_fee']) : null;
        $setting->fill([
            'is_enabled' => $request->boolean('is_enabled'),
            'fee_basis' => $data['fee_basis'],
            'fee_amount' => round((float) $data['fee_amount'], 2),
            'min_fee' => isset($data['min_fee']) ? round((float) $data['min_fee'], 2) : null,
            'currency' => $country->currency_code,
            'updated_by_admin_id' => $this->admin()->id,
        ])->save();

        $activity->log(
            description: 'FBN removal fee settings updated ('.$country->name_en.')',
            subject: $setting,
            causer: $this->admin(),
            properties: ['country' => $country->name_en, 'before' => $before, 'after' => $setting->only(['is_enabled', 'fee_basis', 'fee_amount', 'min_fee'])],
            logName: 'fbn',
            event: 'updated',
        );

        return redirect()->route('admin.fbn.removals.settings', ['country' => $country->id])
            ->with('success', __('fbn_removal.admin.settings_saved', ['country' => $country->localized_name ?? $country->name_en]));
    }

    private function run(callable $action, string $event): RedirectResponse
    {
        try {
            $action();
        } catch (\DomainException|InsufficientStockException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('fbn_removal.admin.done_'.$event));
    }

    private function admin(): Admin
    {
        return Auth::guard('admin')->user();
    }
}
