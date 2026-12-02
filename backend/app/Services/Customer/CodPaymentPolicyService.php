<?php

namespace App\Services\Customer;

use App\Enums\WalletOwnerType;
use App\Models\CartItem;
use App\Models\CountryPaymentGateway;
use App\Models\Customer;
use App\Models\Wallet;
use App\Services\Checkout\CartLineSource;
use App\Support\Money;

/**
 * Client notes M1-3 / M1-12: who may pay cash on delivery, and when a cart may ONLY be paid that way.
 *
 * - Wallet guarantee: when the country's COD gateway has cod_min_wallet_balance > 0, COD is offered only
 *   while the customer's wallet in the order currency holds at least that amount. 0 / NULL keeps the
 *   previous behaviour (no requirement). A COD order paid in full from the wallet leaves nothing to
 *   collect at the door, so placeOrder() skips the guarantee for it.
 * - COD-only products: a cart holding any product flagged is_cod_only can be paid by COD alone.
 */
class CodPaymentPolicyService
{
    public const COD_GATEWAY_CODE = 'cod';

    /**
     * @param  iterable<CartItem>  $cartItems
     */
    public function cartRequiresCodOnly(iterable $cartItems): bool
    {
        foreach ($cartItems as $item) {
            $listing = CartLineSource::resolve($item)?->fulfilmentListing;

            if ($listing?->productVariant?->product?->is_cod_only) {
                return true;
            }
        }

        return false;
    }

    /** Minimum wallet balance the COD gateway demands, in the country's currency (0 = none). */
    public function minimumWalletBalance(?CountryPaymentGateway $codGateway): float
    {
        return Money::round($codGateway?->cod_min_wallet_balance ?? 0);
    }

    /** Why COD is refused by the wallet guarantee, or null when it is allowed. */
    public function walletGuaranteeError(?Customer $customer, ?CountryPaymentGateway $codGateway, string $currency): ?string
    {
        $minimum = $this->minimumWalletBalance($codGateway);
        if ($minimum <= 0) {
            return null;
        }

        $balance = $customer ? $this->walletBalance($customer, $currency) : 0.0;

        if ($balance + 0.00005 >= $minimum) {
            return null;
        }

        return __('common.exceptions.checkout.cod_wallet_minimum_required', [
            'amount' => Money::format($minimum),
            'currency' => $currency,
        ]);
    }

    /** Customer wallet balance in exactly this currency — never converted or summed across currencies. */
    public function walletBalance(Customer $customer, string $currency): float
    {
        $wallet = Wallet::where('owner_type', WalletOwnerType::Customer)
            ->where('owner_id', $customer->id)
            ->where('currency', $currency)
            ->first();

        return (float) ($wallet?->balance ?? 0);
    }
}
