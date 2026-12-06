<?php

namespace App\Services\Customer;

use App\Enums\DeliveryAssignmentStatus;
use App\Enums\WalletOwnerType;
use App\Exceptions\InsufficientBalanceException;
use App\Models\CountryPaymentGateway;
use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\ActivityLoggerService;
use App\Services\LedgerService;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Client note M1-3: when a cash-on-delivery order is refused / not received, an admin deducts the
 * country's "non-receipt deduction fee" (cod_non_receipt_fee on the COD gateway) from the customer's
 * wallet — once per order.
 *
 * - Eligible: a COD order with at least one failed delivery attempt the customer caused
 *   (refused at the door or not available), the fee configured > 0, not charged before.
 * - Amount: the fee, capped at the wallet balance — the wallet never goes negative (WalletService::debit
 *   refuses that), so a short wallet gives up what it holds. Same currency only, never converted.
 * - Writes the wallet debit (wallet_transactions), a balanced ledger pair (Dr customer_payment /
 *   Cr shipping_revenue) and stamps the order, all in one transaction under a row lock (idempotent).
 */
class CodNonReceiptFeeService
{
    public const SOURCE_TYPE = 'cod_non_receipt_fee';

    /** Delivery failure reasons that count as the customer not receiving the order. */
    public const NON_RECEIPT_FAILURE_REASONS = ['customer_refused', 'customer_not_home'];

    public function __construct(
        private readonly WalletService $walletService,
        private readonly LedgerService $ledgerService,
    ) {}

    /** The configured fee for the order's country (0 = feature off). */
    public function configuredFee(Order $order): float
    {
        $codGateway = CountryPaymentGateway::where('country_id', $order->country_id)
            ->byGatewayCode('cod')
            ->first();

        return Money::round($codGateway?->cod_non_receipt_fee ?? 0);
    }

    public function hasNonReceiptFailure(Order $order): bool
    {
        return DeliveryAssignment::query()
            ->whereIn('sub_order_id', $order->subOrders()->select('id'))
            ->where('status', DeliveryAssignmentStatus::Failed)
            ->whereIn('failure_reason', self::NON_RECEIPT_FAILURE_REASONS)
            ->exists();
    }

    /** Null when the admin may charge the fee now, otherwise the localized reason why not. */
    public function ineligibilityReason(Order $order): ?string
    {
        if ($order->payment_method !== 'cod') {
            return __('admin.orders.cod_non_receipt_fee_not_cod');
        }

        if ($order->cod_non_receipt_fee_charged_at !== null) {
            return __('admin.orders.cod_non_receipt_fee_already_charged');
        }

        if ($this->configuredFee($order) <= 0) {
            return __('admin.orders.cod_non_receipt_fee_not_configured');
        }

        if (! $this->hasNonReceiptFailure($order)) {
            return __('admin.orders.cod_non_receipt_fee_no_failed_delivery');
        }

        return null;
    }

    /**
     * @throws \DomainException with a localized message when the order is not eligible or the wallet is empty/frozen
     */
    public function charge(Order $order, string $adminId): WalletTransaction
    {
        return DB::transaction(function () use ($order, $adminId) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $reason = $this->ineligibilityReason($order);
            if ($reason !== null) {
                throw new \DomainException($reason);
            }

            $wallet = Wallet::where('owner_type', WalletOwnerType::Customer)
                ->where('owner_id', $order->customer_id)
                ->where('currency', $order->currency)
                ->first();

            $amount = Money::round(min($this->configuredFee($order), (float) ($wallet?->balance ?? 0)));
            if (! $wallet || $amount <= 0) {
                throw new \DomainException(__('admin.orders.cod_non_receipt_fee_wallet_empty'));
            }

            $description = "COD non-receipt fee: order {$order->order_number}";

            try {
                $transaction = $this->walletService->debit(
                    $wallet,
                    $amount,
                    self::SOURCE_TYPE,
                    $order->id,
                    $description,
                    $adminId,
                    [
                        'customer_id' => $order->customer_id,
                        'direction' => 'debit',
                        'currency_code' => $wallet->currency,
                        'reference_type' => Order::class,
                        'reference_id' => $order->id,
                    ],
                );
            } catch (InsufficientBalanceException) {
                throw new \DomainException(__('admin.orders.cod_non_receipt_fee_wallet_empty'));
            } catch (\RuntimeException $e) {
                // Frozen wallet (WalletService refuses any movement).
                throw new \DomainException($e->getMessage());
            }

            $this->ledgerService->record($this->ledgerService->newGroupId(), [
                [
                    'account_type' => 'customer_payment',
                    'account_holder_type' => 'customer',
                    'account_holder_id' => $order->customer_id,
                    'debit' => $amount,
                    'credit' => 0,
                    'currency' => $wallet->currency,
                    'reference_type' => 'order',
                    'reference_id' => (string) $order->id,
                    'description' => $description,
                ],
                [
                    'account_type' => 'shipping_revenue',
                    'account_holder_type' => null,
                    'account_holder_id' => null,
                    'debit' => 0,
                    'credit' => $amount,
                    'currency' => $wallet->currency,
                    'reference_type' => 'order',
                    'reference_id' => (string) $order->id,
                    'description' => $description,
                ],
            ]);

            // Shortfall (wallet could not cover the full fee): the order keeps the amount actually taken, the gap is audit-logged.
            $shortfall = Money::round($this->configuredFee($order) - $amount);
            if ($shortfall > 0) {
                app(ActivityLoggerService::class)->log(
                    description: 'COD non-receipt fee short of configured fee (wallet balance insufficient)',
                    subject: $order,
                    properties: ['charged' => $amount, 'shortfall' => $shortfall, 'currency' => $wallet->currency],
                    logName: 'orders',
                    event: 'cod_non_receipt_shortfall',
                );
            }

            $order->update([
                'cod_non_receipt_fee_amount' => $amount,
                'cod_non_receipt_fee_charged_at' => now(),
            ]);

            return $transaction;
        });
    }
}
