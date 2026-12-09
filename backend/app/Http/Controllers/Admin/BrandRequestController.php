<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BrandRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectProductRequestRequest;
use App\Models\BrandRequest;
use App\Services\Catalog\BrandRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin review queue for vendor requests to add a brand.
 */
class BrandRequestController extends Controller
{
    public function __construct(private readonly BrandRequestService $brandRequestService) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', BrandRequestStatus::Pending->value);
        $search = trim((string) $request->query('q', ''));

        $brandRequests = BrandRequest::query()
            ->with(['vendor:id,store_name', 'reviewer:id,name', 'brand:id,name_en,name_ar'])
            ->when(BrandRequestStatus::tryFrom($status), fn ($query, BrandRequestStatus $statusEnum) => $query->where('status', $statusEnum->value))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('name_en', 'like', "%{$search}%")->orWhere('name_ar', 'like', "%{$search}%")))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.brand-requests.index', [
            'brandRequests' => $brandRequests,
            'currentStatus' => BrandRequestStatus::tryFrom($status) ? $status : 'all',
            'pendingCount' => BrandRequest::query()->pending()->count(),
        ]);
    }

    public function approve(BrandRequest $brandRequest): RedirectResponse
    {
        try {
            $brand = $this->brandRequestService->approve($brandRequest, auth('admin')->user());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', __('brand_requests.messages.approved', ['brand' => $brand->name_en]));
    }

    public function reject(RejectProductRequestRequest $request, BrandRequest $brandRequest): RedirectResponse
    {
        try {
            $this->brandRequestService->reject($brandRequest, auth('admin')->user(), $request->validated('rejection_reason'));
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', __('brand_requests.messages.rejected'));
    }
}
