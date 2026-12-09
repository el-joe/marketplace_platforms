<?php

namespace App\Http\Controllers\Partner;

use App\Enums\BrandRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Partner\StoreBrandRequestSubmission;
use App\Models\BrandRequest;
use App\Services\Catalog\BrandRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Vendors ask the admin to add a brand; the admin approves or rejects it.
 */
class BrandRequestController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = BrandRequestStatus::tryFrom((string) $request->query('status'));

        $brandRequests = BrandRequest::query()
            ->where('vendor_id', Auth::guard('vendor')->user()->vendor_id)
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter->value))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('partner.brand-requests.index', [
            'brandRequests' => $brandRequests,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(StoreBrandRequestSubmission $request, BrandRequestService $brandRequestService): RedirectResponse
    {
        $brandRequestService->submit(
            $request->safe()->except('logo'),
            Auth::guard('vendor')->user(),
            $request->file('logo'),
        );

        return redirect()
            ->route('partner.brand-requests.index')
            ->with('success', __('brand_requests.messages.submitted'));
    }
}
