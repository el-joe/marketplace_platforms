<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\FbnRemovalRequest;
use App\Models\Vendor;
use App\Models\WarehouseInventory;
use App\Services\Fbn\FbnRemovalService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Vendor side of FBN removal: request a withdrawal of stock from a Nawy warehouse, see the fee quote, track / cancel. */
class FbnRemovalController extends Controller
{
    public function __construct(private readonly FbnRemovalService $removals) {}

    private function vendor(): Vendor
    {
        return Auth::guard('vendor')->user()->vendor;
    }

    public function index(): View
    {
        return view('partner.fbn-removals.index', [
            'removals' => FbnRemovalRequest::where('vendor_id', $this->vendor()->id)
                ->with(['vendorListing.productVariant.product', 'warehouse:id,name'])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $inventory = $this->inventoryFor($request->string('inventory')->toString());
        $quote = $this->removals->quote($inventory, 1);
        $wallet = app(WalletService::class)->getOrCreateWallet('vendor', $this->vendor()->id, $quote['currency']);

        return view('partner.fbn-removals.create', [
            'inventory' => $inventory,
            'available' => $this->removals->available($inventory),
            'setting' => $this->removals->settingFor($inventory->warehouse),
            'walletBalance' => (float) $wallet->balance,
            'currency' => $quote['currency'],
        ]);
    }

    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate(['inventory' => ['required', 'string'], 'quantity' => ['required', 'integer', 'min:1']]);
        $inventory = $this->inventoryFor($data['inventory']);

        return response()->json($this->removals->quote($inventory, (int) $data['quantity']) + ['available' => $this->removals->available($inventory)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_inventory_id' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in(FbnRemovalRequest::PAYMENT_METHODS)],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'vendor_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $inventory = $this->inventoryFor($data['warehouse_inventory_id']);
        $removal = $this->removals->submit($this->vendor(), Auth::guard('vendor')->user(), $inventory, $data);

        return redirect()->route('partner.fbn-removals.index')
            ->with('success', __('fbn_removal.partner.submitted', ['number' => $removal->request_number]));
    }

    public function cancel(FbnRemovalRequest $removal): RedirectResponse
    {
        abort_unless($removal->vendor_id === $this->vendor()->id, 404);

        try {
            $this->removals->cancel($removal, Auth::guard('vendor')->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('fbn_removal.partner.cancelled'));
    }

    private function inventoryFor(string $id): WarehouseInventory
    {
        $inventory = WarehouseInventory::with(['warehouse', 'vendorListing.productVariant.product'])->findOrFail($id);
        abort_unless($this->removals->isRemovable($inventory, $this->vendor()), 404);

        return $inventory;
    }
}
