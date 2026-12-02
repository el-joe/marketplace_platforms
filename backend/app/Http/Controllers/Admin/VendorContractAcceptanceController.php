<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketerSellerContract;
use App\Models\Vendor;
use App\Models\VendorCategoryEnrollment;
use App\Models\VendorContract;
use Illuminate\View\View;

/**
 * One vendor's contract signatures and enrollment status, for both category scopes.
 */
class VendorContractAcceptanceController extends Controller
{
    public function index(Vendor $vendor): View
    {
        $contracts = VendorContract::where('vendor_id', $vendor->id)
            ->with(['contractTemplate', 'classifiedCategory', 'productCategory', 'product:id,name_en,name_ar', 'signedByVendorAdmin:id,name'])
            ->orderByDesc('signed_at')
            ->paginate(30);

        $enrollments = VendorCategoryEnrollment::where('vendor_id', $vendor->id)
            ->with(['classifiedCategory:id,name_en,name_ar', 'productCategory:id,name_en,name_ar'])
            ->orderBy('status')
            ->get();

        // Seller-marketer collaboration contracts whose Display On includes the seller profile (a separate concept).
        $marketerContracts = MarketerSellerContract::where('vendor_id', $vendor->id)
            ->whereHas('template.displayDestinations', fn ($query) => $query->where('key', 'seller_profile'))
            ->with(['marketer:id,name', 'template:id,name', 'campaign:id,title'])
            ->orderByDesc('signed_at')
            ->paginate(15, ['*'], 'marketer_contracts_page');

        return view('admin.vendors.contracts.index', compact('vendor', 'contracts', 'enrollments', 'marketerContracts'));
    }

    /**
     * The exact text of one signed contract version (frozen at signing), opened on demand
     * from the vendor's signature history instead of being shown inline.
     */
    public function show(Vendor $vendor, VendorContract $contract): View
    {
        abort_unless($contract->vendor_id === $vendor->id, 404);

        $contract->load(['contractTemplate', 'signedByVendorAdmin:id,name']);

        return view('admin.vendors.contracts.show', compact('vendor', 'contract'));
    }
}
