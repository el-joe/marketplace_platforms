<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Services\ActivityLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** M1-02: Admin → In-store → Store staff (cashiers, supervisors, managers) who sign in to the pos. panel. */
class StoreStaffController extends Controller
{
    public function __construct(private readonly ActivityLoggerService $activity) {}

    public function index(Request $request): View
    {
        $staff = StoreStaff::with('stores:id,name_en,name_ar,code')
            ->when($request->query('store_id'), fn ($q, $id) => $q->whereHas('stores', fn ($s) => $s->where('stores.id', $id)))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.store-staff.index', [
            'staff' => $staff,
            'stores' => Store::orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'code']),
            'posUrl' => request()->getScheme().'://'.config('app.subdomains.pos', 'pos').'.'.config('app.domain').(in_array(request()->getPort(), [80, 443], true) ? '' : ':'.request()->getPort()),
        ]);
    }

    public function create(): View
    {
        return view('admin.store-staff.form', ['member' => new StoreStaff(['role' => StoreStaff::ROLE_CASHIER, 'status' => 'active']), 'stores' => Store::where('is_active', true)->orderBy('name_en')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $member = new StoreStaff($data['attributes']);
        $member->setPin($data['pin']);
        $member->save();
        $member->stores()->sync($data['stores']);
        $this->activity->log('store_staff_created', $member, auth('admin')->user(), ['role' => $member->role, 'stores' => $data['stores']], 'pos', 'store_staff_created');

        return redirect()->route('admin.store-staff.index')->with('success', __('loyalty.admin.staff.saved'));
    }

    public function edit(StoreStaff $storeStaff): View
    {
        return view('admin.store-staff.form', ['member' => $storeStaff->load('stores'), 'stores' => Store::orderBy('name_en')->get()]);
    }

    public function update(Request $request, StoreStaff $storeStaff): RedirectResponse
    {
        $data = $this->validated($request, $storeStaff);
        $storeStaff->fill($data['attributes']);
        if ($data['pin']) {
            $storeStaff->setPin($data['pin']);
        }
        $storeStaff->save();
        $storeStaff->stores()->sync($data['stores']);
        $this->activity->log('store_staff_updated', $storeStaff, auth('admin')->user(), ['role' => $storeStaff->role, 'status' => $storeStaff->status, 'stores' => $data['stores']], 'pos', 'store_staff_updated');

        return redirect()->route('admin.store-staff.index')->with('success', __('loyalty.admin.staff.saved'));
    }

    /** @return array{attributes: array<string, mixed>, pin: ?string, stores: array<int, string>} */
    private function validated(Request $request, ?StoreStaff $member = null): array
    {
        $request->merge(['phone' => '+'.ltrim(preg_replace('/\D/', '', (string) $request->input('phone')), '0')]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'min:8', 'max:30', Rule::unique('store_staff', 'phone')->ignore($member?->id)],
            'email' => ['nullable', 'email', 'max:150'],
            'role' => ['required', Rule::in(StoreStaff::ROLES)],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'password' => [$member ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
            'pin' => ['nullable', 'digits_between:4,8', Rule::requiredIf(fn () => ! $member?->pin_hash && in_array($request->input('role'), [StoreStaff::ROLE_SUPERVISOR, StoreStaff::ROLE_MANAGER], true))],
            'locale' => ['nullable', Rule::in(['ar', 'en'])],
            'stores' => ['required', 'array', 'min:1'],
            'stores.*' => ['uuid', 'exists:stores,id'],
        ]);

        $attributes = collect($data)->only(['name', 'phone', 'email', 'role', 'status', 'locale'])->all();
        if (! empty($data['password'])) {
            $attributes['password'] = $data['password'];
        }

        return ['attributes' => $attributes, 'pin' => $data['pin'] ?? null, 'stores' => $data['stores']];
    }
}
