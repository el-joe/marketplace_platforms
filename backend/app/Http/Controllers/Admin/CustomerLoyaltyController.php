<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\ActivityLoggerService;
use App\Services\Loyalty\LoyaltyAccountService;
use App\Services\Loyalty\LoyaltyLedgerService;
use App\Services\Loyalty\LoyaltyProgramResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** M1-02: Admin → Customer → Loyalty: card summary, the full points ledger and a reasoned adjustment. */
class CustomerLoyaltyController extends Controller
{
    public function __construct(
        private readonly LoyaltyAccountService $account,
        private readonly LoyaltyLedgerService $ledger,
        private readonly LoyaltyProgramResolver $programs,
        private readonly ActivityLoggerService $activity,
    ) {}

    public function show(Request $request, Customer $customer): View
    {
        $filter = in_array($request->query('filter'), LoyaltyAccountService::FILTERS, true) ? $request->query('filter') : 'all';

        return view('admin.customers.loyalty', [
            'customer' => $customer->load('loyaltyTier', 'country'),
            'summary' => $this->account->summary($customer),
            'transactions' => $this->account->history($customer, $filter, 30)->withQueryString(),
            'filter' => $filter,
            'sales' => $customer->storeSales()->with('store')->latest()->limit(20)->get(),
            'canAdjust' => (bool) auth('admin')->user()?->can('loyalty.adjust'),
        ]);
    }

    public function adjust(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'adjustment' => ['required', 'numeric', 'not_in:0', 'between:-1000000,1000000'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $countryId = $this->programs->countryIdForCustomer($customer);
        abort_unless($countryId, 422, __('loyalty.errors.no_program'));

        $txn = $this->ledger->adjust($customer, $countryId, (float) $data['adjustment'], [
            'note' => $data['reason'],
            'created_by_type' => 'admin',
            'created_by_id' => auth('admin')->id(),
        ]);
        $this->activity->log('Loyalty points adjusted', $customer, auth('admin')->user(), [
            'adjustment' => (float) $data['adjustment'],
            'reason' => $data['reason'],
            'transaction_id' => $txn?->id,
            'new_balance' => (float) $customer->fresh()->loyalty_points,
        ], 'customers', 'loyalty_adjusted');

        return back()->with('success', __('loyalty.admin.customer.adjusted'));
    }
}
