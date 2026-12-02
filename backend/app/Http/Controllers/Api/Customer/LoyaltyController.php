<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\StoreSale;
use App\Services\Loyalty\LoyaltyAccountService;
use App\Services\Loyalty\LoyaltyCardTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * M1-02: customer "Nawy card & points" API — /api/customer/v1/{country}/loyalty/* and store-purchases/*.
 * Balances are per country: the storefront country of the request.
 */
class LoyaltyController extends Controller
{
    public function __construct(
        private readonly LoyaltyAccountService $account,
        private readonly LoyaltyCardTokenService $cardTokens,
    ) {}

    public function summary(Request $request, string $country): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->account->summary($this->customer(), $this->countryId($request))]);
    }

    public function transactions(Request $request, string $country): JsonResponse
    {
        $filter = in_array($request->query('filter'), LoyaltyAccountService::FILTERS, true) ? $request->query('filter') : 'all';
        $page = $this->account->history($this->customer(), $filter, (int) $request->query('per_page', 20), $this->countryId($request));

        return response()->json([
            'success' => true,
            'data' => collect($page->items())->map(fn ($txn) => $this->account->transactionPayload($txn))->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'filter' => $filter],
        ]);
    }

    /** A fresh signed member QR (the card calls this every 60 s). */
    public function cardToken(string $country): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->cardTokens->issue($this->customer())])
            ->header('Cache-Control', 'no-store');
    }

    public function storePurchases(Request $request, string $country): JsonResponse
    {
        $page = StoreSale::with('store:id,name_en,name_ar')
            ->withSum('items as items_count', 'qty')
            ->where('customer_id', $this->customer()->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => collect($page->items())->map(fn (StoreSale $sale) => $this->account->salePayload($sale))->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function storePurchase(string $country, string $saleNumber): JsonResponse
    {
        $sale = StoreSale::with(['store', 'items', 'payments'])
            ->where('customer_id', $this->customer()->id)
            ->where('sale_number', $saleNumber)
            ->firstOrFail();

        return response()->json(['success' => true, 'data' => $this->account->salePayload($sale, withItems: true)]);
    }

    private function customer(): Customer
    {
        /** @var Customer */
        return Auth::guard('customer')->user();
    }

    private function countryId(Request $request): ?string
    {
        return $request->attributes->get('country')?->id ?? $this->customer()->country_id;
    }
}
