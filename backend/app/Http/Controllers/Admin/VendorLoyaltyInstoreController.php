<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Services\ActivityLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin switch: may this vendor sell in person with Nawy loyalty points (vendor panel → Nawy loyalty sale)? */
class VendorLoyaltyInstoreController extends Controller
{
    public function __invoke(Request $request, Vendor $vendor): RedirectResponse
    {
        $enabled = $request->boolean('loyalty_instore_enabled');
        $vendor->update(['loyalty_instore_enabled' => $enabled]);
        app(ActivityLoggerService::class)->log('vendor_loyalty_instore_toggled', $vendor, auth('admin')->user(), ['enabled' => $enabled], 'vendors', 'loyalty_instore');

        return back()->with('success', __('loyalty.vendor_instore.admin.saved'));
    }
}
