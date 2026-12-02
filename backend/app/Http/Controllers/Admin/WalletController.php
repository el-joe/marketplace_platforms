<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryAgentCodSettlementStatus;
use App\Enums\WalletTransactionType;
use App\Enums\WalletWithdrawalRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\DeliveryAgent;
use App\Models\DeliveryAgentCodSettlement;
use App\Models\Marketer;
use App\Models\MarketerCampaignConversion;
use App\Models\MarketerCampaignInvitation;
use App\Models\Wallet;
use App\Models\WalletWithdrawalRequest;
use App\Notifications\Marketer\PayoutProcessedNotification;
use App\Services\LedgerService;
use App\Services\Marketer\MarketerEarningsService;
use App\Services\Marketer\MarketerSaleSettlementService;
use App\Services\MarketerCampaignService;
use App\Services\WalletService;
use App\Traits\HasDataTable;
use App\Traits\HasExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WalletController extends Controller
{
    use HasDataTable;
    use HasExport;

    public function __construct(private WalletService $walletService) {}

    public function index(Request $request): View|StreamedResponse
    {
        if ($request->filled('export')) {
            return $this->exportWallets($request);
        }

        return view('admin.wallets.index');
    }

    /**
     * Base query for the wallets listing.
     *
     * Wallet.owner is polymorphic (owner_type/owner_id, resolved via a manual
     * accessor, not an Eloquent relation) so we left-join customers directly
     * for search/display when owner_type = customer. Other owner types show
     * their raw owner_id since wallets aren't limited to customers.
     */
    private function buildWalletsQuery(Request $request): Builder
    {
        $query = Wallet::query()
            ->leftJoin('customers', function ($join) {
                $join->on('customers.id', '=', 'wallets.owner_id')
                    ->where('wallets.owner_type', '=', 'customer');
            })
            ->select([
                'wallets.id',
                'wallets.owner_type',
                'wallets.owner_id',
                'wallets.balance',
                'wallets.pending_balance',
                'wallets.currency',
                'wallets.is_frozen',
                'wallets.frozen_reason',
                'wallets.created_at',
                'customers.name as customer_name',
                'customers.email as customer_email',
            ]);

        return $this->applyFilters($query, $request, [
            'search' => fn ($q, $v) => $q->where(function ($sub) use ($v) {
                $sub->where('customers.name', 'like', "%{$v}%")
                    ->orWhere('customers.email', 'like', "%{$v}%");
            }),
            'owner_type' => fn ($q, $v) => $q->where('wallets.owner_type', $v),
            'currency' => fn ($q, $v) => $q->where('wallets.currency', $v),
            'status' => fn ($q, $v) => $v === 'frozen'
                ? $q->where('wallets.is_frozen', true)
                : $q->where('wallets.is_frozen', false),
            'date_from' => fn ($q, $v) => $q->where('wallets.created_at', '>=', admin_day_start($v)),
            'date_to' => fn ($q, $v) => $q->where('wallets.created_at', '<=', admin_day_end($v)),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $columns = [
            0 => ['searchable_columns' => ['customers.name', 'customers.email'], 'orderable_column' => 'customers.name'],
            1 => ['orderable_column' => 'wallets.owner_type'],
            2 => ['orderable_column' => 'wallets.balance'],
            3 => ['orderable_column' => 'wallets.pending_balance'],
            4 => ['orderable_column' => 'wallets.currency'],
            5 => ['orderable_column' => 'wallets.is_frozen'],
            6 => [],
        ];

        $query = $this->buildWalletsQuery($request);

        return $this->dataTableResponse($request, $query, $columns, function ($row) {
            return [
                'id' => $row->id,
                'owner' => e($row->customer_name ?? $row->owner_id),
                'owner_type' => $row->owner_type->value,
                'balance' => number_format($row->balance, 2),
                'pending_balance' => number_format($row->pending_balance, 2),
                'currency' => strtoupper($row->currency),
                'status' => $row->is_frozen ? 'frozen' : 'active',
                'show_url' => route('admin.wallets.show', $row->id),
            ];
        });
    }

    /**
     * Excel export of wallets matching current filters.
     *
     * Balances are grouped/exported by currency — NEVER summed across
     * currencies. Rows are ordered by currency so a spreadsheet reader can
     * visually group each currency's wallets together.
     */
    private function exportWallets(Request $request): StreamedResponse
    {
        $wallets = $this->buildWalletsQuery($request)
            ->orderBy('wallets.currency')
            ->orderByDesc('wallets.created_at')
            ->get();

        $headers = ['Customer', 'Email', 'Balance', 'Currency', 'Status'];

        $rows = $wallets->map(fn ($row) => [
            $row->customer_name ?? $row->owner_id,
            $row->customer_email ?? '',
            number_format($row->balance, 2),
            strtoupper($row->currency),
            $row->is_frozen ? 'Frozen' : 'Active',
        ]);

        return match ($request->input('export')) {
            'excel' => $this->exportExcel('wallets', $headers, $rows),
            'csv' => $this->exportCsv('wallets', $headers, $rows),
            'word' => $this->exportWord('wallets', 'Wallets', $rows),
            'pdf' => $this->exportPdf('wallets', 'Wallets', $rows, $headers ?? []),
            default => abort(400, 'Invalid export format.'),
        };
    }

    public function show(Wallet $wallet)
    {
        $transactions = $wallet->transactions()->paginate(30);
        $breakdown = $this->marketerBreakdown($wallet);

        return view('admin.wallets.show', compact('wallet', 'transactions', 'breakdown'));
    }

    public function adjustBalance(Request $request, Wallet $wallet)
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(WalletTransactionType::class)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $amountCents = round((float) $data['amount'], 2);

        if ($data['type'] === WalletTransactionType::Credit->value) {
            $this->walletService->credit($wallet, $amountCents, 'admin_adjustment', null, $data['description'], $admin->id);
        } else {
            $this->walletService->debit($wallet, $amountCents, 'admin_adjustment', null, $data['description'], $admin->id);
        }

        return back()->with('success', 'Balance adjusted successfully.');
    }

    public function freezeWallet(Request $request, Wallet $wallet)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $wallet->update(['is_frozen' => true, 'frozen_reason' => $request->reason]);

        return back()->with('success', 'Wallet frozen.');
    }

    public function unfreezeWallet(Wallet $wallet)
    {
        $wallet->update(['is_frozen' => false, 'frozen_reason' => null]);

        return back()->with('success', 'Wallet unfrozen.');
    }

    public function withdrawalRequests(Request $request)
    {
        $requests = WalletWithdrawalRequest::with('wallet')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(25);

        // Marketer wallets: gross -> platform cut -> VAT -> net of the commissions (P11) + net of own-listing sales.
        $breakdowns = [];
        foreach ($requests as $wr) {
            $b = $this->marketerBreakdown($wr->wallet);
            if ($b) {
                $breakdowns[$wr->id] = $b;
            }
        }

        return view('admin.wallets.withdrawal-requests', compact('requests', 'breakdowns'));
    }

    /** @return array{commissions: array, sales: array}|null null for non-marketer wallets */
    private function marketerBreakdown(?Wallet $wallet): ?array
    {
        if (! $wallet || ($wallet->owner_type->value ?? $wallet->owner_type) !== 'marketer') {
            return null;
        }

        return [
            'commissions' => app(MarketerEarningsService::class)->totalsForMarketer($wallet->owner_id),
            'sales' => app(MarketerSaleSettlementService::class)->totalsFor($wallet->owner_id),
        ];
    }

    public function approveWithdrawal(WalletWithdrawalRequest $withdrawal)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $this->walletService->approveWithdrawal($withdrawal, $admin);

        // enhancement.md P-16: paying out a marketer's withdrawal is the
        // final step of the commission lifecycle — record the balanced
        // double-entry ledger posting (mirrors PayoutController::approve's
        // vendor seller_payable <-> platform_revenue pattern) and mark
        // every conversion this payout covers as paid/commissioned so
        // they are never paid out twice.
        $owner = $withdrawal->wallet->owner;
        if ($owner instanceof Marketer) {
            $this->settleMarketerWithdrawalLedgerAndConversions($withdrawal, $owner);
        }

        return back()->with('success', 'Withdrawal approved.');
    }

    private function settleMarketerWithdrawalLedgerAndConversions(WalletWithdrawalRequest $withdrawal, Marketer $marketer): void
    {
        $ledger = app(LedgerService::class);
        $groupId = $ledger->newGroupId();

        $ledger->record($groupId, [
            [
                'account_type' => 'marketer_payable',
                'account_holder_type' => 'marketer',
                'account_holder_id' => $marketer->id,
                'debit' => $withdrawal->amount,
                'credit' => 0,
                'currency' => $withdrawal->currency,
                'reference_type' => 'withdrawal',
                'reference_id' => (string) $withdrawal->id,
                'description' => "Marketer withdrawal approved: {$withdrawal->id}",
            ],
            [
                'account_type' => 'platform_revenue',
                'account_holder_type' => null,
                'account_holder_id' => null,
                'debit' => 0,
                'credit' => $withdrawal->amount,
                'currency' => $withdrawal->currency,
                'reference_type' => 'withdrawal',
                'reference_id' => (string) $withdrawal->id,
                'description' => "Marketer withdrawal approved: {$withdrawal->id}",
            ],
        ]);

        $invitationIds = MarketerCampaignInvitation::where('marketer_id', $marketer->id)->pluck('id');

        $conversionIds = MarketerCampaignConversion::whereIn('invitation_id', $invitationIds)
            ->where('status', 'approved')
            ->whereNotNull('wallet_released_at')
            ->where('commissioned', false)
            ->pluck('id')
            ->all();

        if ($conversionIds) {
            app(MarketerCampaignService::class)->markConversionsPaid($conversionIds, (string) $withdrawal->id);
        }
    }

    public function rejectWithdrawal(Request $request, WalletWithdrawalRequest $withdrawal)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $this->walletService->rejectWithdrawal($withdrawal, $admin, $request->reason);

        return back()->with('success', 'Withdrawal rejected.');
    }

    public function markWithdrawalProcessed(WalletWithdrawalRequest $withdrawal)
    {
        $withdrawal->update(['status' => WalletWithdrawalRequestStatus::Processed, 'processed_at' => now()]);

        $owner = $withdrawal->wallet->owner;
        if ($owner instanceof Marketer) {
            $owner->marketerAdmins->each(
                fn ($ma) => $ma->notify(new PayoutProcessedNotification($withdrawal, $ma->id))
            );
        }

        return back()->with('success', 'Marked as processed.');
    }

    public function codSettlements(Request $request)
    {
        $settlements = DeliveryAgentCodSettlement::with('agent')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(25);

        $agents = DeliveryAgent::select('id', 'name')->orderBy('name')->get();

        return view('admin.wallets.cod-settlements', compact('settlements', 'agents'));
    }

    public function runCodSettlement(Request $request)
    {
        $data = $request->validate([
            'agent_id' => ['required', 'exists:delivery_agents,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $agent = DeliveryAgent::findOrFail($data['agent_id']);
        $settlement = $this->walletService->settleAgentCod($agent, $data['period_start'], $data['period_end']);

        return back()->with('success', "Settlement created (net: {$settlement->net_to_remit} cents).");
    }

    public function markSettlementSettled(DeliveryAgentCodSettlement $settlement)
    {
        $settlement->update(['status' => DeliveryAgentCodSettlementStatus::Settled, 'settled_at' => now()]);

        return back()->with('success', 'Settlement marked as settled.');
    }
}
