<?php

namespace App\Services\Fbn;

use App\Enums\InventoryMovementReferenceType;
use App\Enums\WarehouseType;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Admin;
use App\Models\FbnRemovalFeeSetting;
use App\Models\FbnRemovalRequest;
use App\Models\Vendor;
use App\Models\VendorAdmin;
use App\Models\Warehouse;
use App\Models\WarehouseInventory;
use App\Notifications\Vendor\FbnRemovalRequestUpdated;
use App\Services\ActivityLoggerService;
use App\Services\Inventory\InventoryService;
use App\Services\LedgerService;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Vendor withdrawal of stock from Nawy FBN warehouses (client request 2026-12-09).
 *
 * Flow: vendor submits (quantity reserved on the warehouse row, fee quoted from the warehouse country's setting) →
 * admin approves or rejects (reject / vendor cancel releases the reservation) → admin completes (stock leaves with an
 * outbound movement and the quoted fee is charged).
 *
 * Money (same pair as the FBN inbound fee): deduct_from_payout posts Dr seller_payable / Cr platform_revenue and the
 * fee stays fee_status=pending until the next payout deducts it (PayoutCalculationService). pay_now debits the vendor
 * wallet (Dr wallet_liability / Cr platform_revenue); if the wallet is short or frozen the fee falls back to the payout.
 */
class FbnRemovalService
{
    public const LEDGER_REFERENCE = 'fbn_removal_fee';

    public const WALLET_SOURCE = 'fbn_removal_fee';

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly LedgerService $ledger,
        private readonly WalletService $wallets,
        private readonly ActivityLoggerService $activity,
    ) {}

    public function settingFor(?Warehouse $warehouse): ?FbnRemovalFeeSetting
    {
        return $warehouse?->country_id ? FbnRemovalFeeSetting::where('country_id', $warehouse->country_id)->first() : null;
    }

    /**
     * @return array{basis: string|null, rate: float, amount: float, currency: string}
     */
    public function quote(WarehouseInventory $inventory, int $quantity): array
    {
        $warehouse = $inventory->warehouse;
        $setting = $this->settingFor($warehouse);
        $currency = $setting?->currency ?? ($inventory->vendorListing?->currency ?? 'AED');

        if (! $setting || ! $setting->is_enabled) {
            return ['basis' => null, 'rate' => 0.0, 'amount' => 0.0, 'currency' => $currency];
        }

        $rate = (float) $setting->fee_amount;
        $amount = $setting->fee_basis === FbnRemovalFeeSetting::BASIS_PER_UNIT ? $rate * max(0, $quantity) : $rate;
        if ($setting->min_fee !== null && (float) $setting->min_fee > 0) {
            $amount = max($amount, (float) $setting->min_fee);
        }

        return ['basis' => $setting->fee_basis, 'rate' => $rate, 'amount' => Money::round($amount), 'currency' => $currency];
    }

    public function available(WarehouseInventory $inventory): int
    {
        return max(0, (int) $inventory->quantity_on_hand - (int) $inventory->quantity_reserved);
    }

    /** The vendor may only withdraw their own listing's stock held in a Nawy FBN warehouse. */
    public function isRemovable(WarehouseInventory $inventory, Vendor $vendor): bool
    {
        return $inventory->vendor_listing_id !== null
            && $inventory->vendorListing?->vendor_id === $vendor->id
            && $inventory->warehouse?->type === WarehouseType::PlatformFbn;
    }

    /**
     * @param  array{quantity: int, payment_method: string, delivery_address: string, contact_phone?: string|null, vendor_notes?: string|null}  $data
     */
    public function submit(Vendor $vendor, VendorAdmin $actor, WarehouseInventory $inventory, array $data): FbnRemovalRequest
    {
        if (! $this->isRemovable($inventory, $vendor)) {
            abort(404);
        }

        return DB::transaction(function () use ($vendor, $actor, $inventory, $data) {
            $locked = WarehouseInventory::whereKey($inventory->id)->lockForUpdate()->firstOrFail();
            $quantity = (int) $data['quantity'];
            $available = $this->available($locked);
            if ($quantity < 1 || $quantity > $available) {
                throw ValidationException::withMessages(['quantity' => __('fbn_removal.errors.quantity_exceeds', ['available' => $available])]);
            }

            $quote = $this->quote($inventory, $quantity);
            $request = FbnRemovalRequest::create([
                'vendor_id' => $vendor->id,
                'vendor_listing_id' => $locked->vendor_listing_id,
                'warehouse_id' => $locked->warehouse_id,
                'warehouse_inventory_id' => $locked->id,
                'quantity' => $quantity,
                'status' => FbnRemovalRequest::STATUS_PENDING,
                'payment_method' => $data['payment_method'],
                'fee_basis' => $quote['basis'],
                'fee_rate' => $quote['rate'],
                'fee_amount' => $quote['amount'],
                'currency' => $quote['currency'],
                'delivery_address' => $data['delivery_address'],
                'contact_phone' => $data['contact_phone'] ?? null,
                'vendor_notes' => $data['vendor_notes'] ?? null,
            ]);

            $allocations = $this->inventory->reserve(
                $inventory->vendorListing, $quantity, InventoryMovementReferenceType::FbnRemovalRequest->value, $request->id,
                'vendor', $actor->id, $locked->warehouse_id, 'FBN removal requested: '.$request->request_number,
            );
            // The row is locked and was checked above, so the preferred row covers it all; anything else is a bug.
            if (count($allocations) !== 1 || $allocations[0]['warehouse_inventory_id'] !== $locked->id) {
                throw new \LogicException('FBN removal reservation spilled outside the requested warehouse row.');
            }

            return $request;
        });
    }

    public function approve(FbnRemovalRequest $request, Admin $admin, ?string $notes = null): FbnRemovalRequest
    {
        $this->transition($request, [FbnRemovalRequest::STATUS_PENDING], function (FbnRemovalRequest $locked) use ($admin, $notes) {
            $locked->update([
                'status' => FbnRemovalRequest::STATUS_APPROVED,
                'approved_by_admin_id' => $admin->id,
                'approved_at' => now(),
                'admin_notes' => $notes ?? $locked->admin_notes,
            ]);
        });

        return $this->after($request, $admin, 'approved');
    }

    public function reject(FbnRemovalRequest $request, Admin $admin, string $reason): FbnRemovalRequest
    {
        $this->transition($request, [FbnRemovalRequest::STATUS_PENDING, FbnRemovalRequest::STATUS_APPROVED], function (FbnRemovalRequest $locked) use ($admin, $reason) {
            $this->release($locked, 'admin', $admin->id, 'FBN removal rejected: '.$locked->request_number);
            $locked->update([
                'status' => FbnRemovalRequest::STATUS_REJECTED,
                'rejection_reason' => $reason,
                'rejected_by_admin_id' => $admin->id,
                'rejected_at' => now(),
            ]);
        });

        return $this->after($request, $admin, 'rejected');
    }

    public function cancel(FbnRemovalRequest $request, VendorAdmin $actor): FbnRemovalRequest
    {
        $this->transition($request, [FbnRemovalRequest::STATUS_PENDING], function (FbnRemovalRequest $locked) use ($actor) {
            $this->release($locked, 'vendor', $actor->id, 'FBN removal cancelled: '.$locked->request_number);
            $locked->update(['status' => FbnRemovalRequest::STATUS_CANCELLED, 'cancelled_at' => now()]);
        });

        return $request->refresh();
    }

    /** Stock leaves the warehouse (reserved + on_hand drop together) and the quoted fee is charged. */
    public function complete(FbnRemovalRequest $request, Admin $admin): FbnRemovalRequest
    {
        $this->transition($request, [FbnRemovalRequest::STATUS_APPROVED], function (FbnRemovalRequest $locked) use ($admin) {
            $this->inventory->commit(
                [['warehouse_inventory_id' => $locked->warehouse_inventory_id, 'quantity' => $locked->quantity]],
                InventoryMovementReferenceType::FbnRemovalRequest->value, $locked->id, 'admin', $admin->id,
                'FBN removal completed: '.$locked->request_number,
            );
            $locked->update([
                'status' => FbnRemovalRequest::STATUS_COMPLETED,
                'completed_by_admin_id' => $admin->id,
                'completed_at' => now(),
            ]);
            $this->charge($locked);
        });

        return $this->after($request, $admin, 'completed');
    }

    private function charge(FbnRemovalRequest $request): void
    {
        $amount = (float) $request->fee_amount;
        if ($amount <= 0) {
            return;
        }

        if ($request->payment_method === FbnRemovalRequest::PAY_NOW) {
            try {
                $wallet = $this->wallets->getOrCreateWallet('vendor', (string) $request->vendor_id, (string) $request->currency);
                $transaction = $this->wallets->debit($wallet, $amount, self::WALLET_SOURCE, (string) $request->id, 'FBN removal fee '.$request->request_number);
                $request->update(['fee_status' => FbnRemovalRequest::FEE_PAID, 'fee_settlement' => 'wallet', 'wallet_transaction_id' => $transaction->id, 'fee_charged_at' => now()]);
                $this->postLedger($request, 'wallet_liability');

                return;
            } catch (InsufficientBalanceException|\RuntimeException) {
                // Wallet short or frozen: the fee is collected from the next payout instead.
            }
        }

        $request->update(['fee_status' => FbnRemovalRequest::FEE_PENDING, 'fee_settlement' => 'payout', 'fee_charged_at' => now()]);
        $this->postLedger($request, 'seller_payable');
    }

    private function postLedger(FbnRemovalRequest $request, string $vendorAccount): void
    {
        $amount = (float) $request->fee_amount;
        $description = 'FBN removal fee '.$request->request_number;

        $this->ledger->record($this->ledger->newGroupId(), [
            ['account_type' => $vendorAccount, 'account_holder_type' => 'vendor', 'account_holder_id' => $request->vendor_id, 'debit' => $amount, 'credit' => 0, 'currency' => $request->currency, 'reference_type' => self::LEDGER_REFERENCE, 'reference_id' => (string) $request->id, 'description' => $description],
            ['account_type' => 'platform_revenue', 'account_holder_type' => null, 'account_holder_id' => null, 'debit' => 0, 'credit' => $amount, 'currency' => $request->currency, 'reference_type' => self::LEDGER_REFERENCE, 'reference_id' => (string) $request->id, 'description' => $description],
        ]);
    }

    private function release(FbnRemovalRequest $request, string $actorType, string $actorId, string $reason): void
    {
        $this->inventory->release(
            [['warehouse_inventory_id' => $request->warehouse_inventory_id, 'quantity' => $request->quantity]],
            InventoryMovementReferenceType::FbnRemovalRequest->value, $request->id, $actorType, $actorId, $reason,
        );
    }

    /** @param  array<int, string>  $from */
    private function transition(FbnRemovalRequest $request, array $from, callable $apply): void
    {
        DB::transaction(function () use ($request, $from, $apply) {
            $locked = FbnRemovalRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, $from, true)) {
                throw new \DomainException(__('fbn_removal.errors.invalid_status'));
            }
            $apply($locked);
        });
    }

    private function after(FbnRemovalRequest $request, Admin $admin, string $event): FbnRemovalRequest
    {
        $request->refresh();

        $this->activity->log(
            description: 'FBN removal request '.$event,
            subject: $request,
            causer: $admin,
            properties: ['request_number' => $request->request_number, 'quantity' => $request->quantity, 'fee_amount' => (float) $request->fee_amount, 'currency' => $request->currency, 'fee_status' => $request->fee_status],
            logName: 'fbn',
            event: $event,
        );

        Notification::send($request->vendor->vendorAdmins, new FbnRemovalRequestUpdated($request));

        return $request;
    }
}
