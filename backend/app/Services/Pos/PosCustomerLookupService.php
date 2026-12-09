<?php

namespace App\Services\Pos;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\VendorAdmin;
use App\Services\Customer\ReferralService;
use App\Services\Loyalty\LoyaltyCardTokenService;
use App\Services\Loyalty\LoyaltyLedgerService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * M1-02: identify the customer at the till — by scanning the dynamic Nawy card QR (verified) or by phone
 * (unverified until an OTP is confirmed). Only a MASKED name/phone, the tier and the balance reach the till, and
 * phone lookups are rate limited per cashier, so the till cannot be used to harvest customer data.
 * The identification lives in the cashier's session (never trusted from the browser).
 */
class PosCustomerLookupService
{
    public const SESSION_KEY = 'pos_customer';

    public function __construct(
        private readonly LoyaltyCardTokenService $cardTokens,
        private readonly LoyaltyLedgerService $ledger,
    ) {}

    public function byPhone(Request $request, Store $store, StoreStaff|VendorAdmin $staff, string $phone): ?Customer
    {
        $key = 'pos-phone-lookup:'.$staff->id;
        $limit = max(5, (int) setting('pos_phone_lookup_per_minute', 30));
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw ValidationException::withMessages(['phone' => __('pos.errors.too_many_lookups')]);
        }
        RateLimiter::hit($key, 60);

        $normalized = $this->normalizePhone($phone, $store);
        $customer = Customer::where('phone', $normalized)->first();
        if ($customer) {
            $this->remember($request, $customer, 'phone', verified: false);
        }

        return $customer;
    }

    public function byToken(Request $request, string $token): ?Customer
    {
        $customer = $this->cardTokens->verify($token);
        if ($customer) {
            $this->remember($request, $customer, 'dynamic_qr', verified: true);
        }

        return $customer;
    }

    /** Create a member in 10 seconds from a phone (+ optional name); they finish their account on the website/app. */
    public function enrol(Request $request, Store $store, string $phone, ?string $name): Customer
    {
        $normalized = $this->normalizePhone($phone, $store);
        if (Customer::where('phone', $normalized)->exists()) {
            throw ValidationException::withMessages(['phone' => __('pos.errors.phone_exists')]);
        }

        $customer = Customer::create([
            'name' => $name ?: __('pos.customer.default_name'),
            'phone' => $normalized,
            'email' => preg_replace('/\D/', '', $normalized).'@instore.nawy.invalid',
            'password' => Str::random(32),
            'country_id' => $store->country_id,
            'status' => CustomerStatus::Active,
            'referral_code' => app(ReferralService::class)->generateUniqueCode(),
            'locale' => app()->getLocale(),
        ]);
        $this->ledger->ensureMemberNumber($customer);

        $storefront = rtrim((string) config('app.frontend_url'), '/');
        app(WhatsAppService::class)->send($normalized, __('pos.customer.welcome_message', ['store' => $store->localizedName(), 'url' => $storefront]));

        $this->remember($request, $customer, 'phone', verified: false);

        return $customer;
    }

    /** @return array{id: string, via: string, verified: bool}|null */
    public function current(Request $request): ?array
    {
        return $request->session()->get(self::SESSION_KEY);
    }

    public function markVerified(Request $request, string $customerId): void
    {
        $current = $this->current($request);
        if ($current && $current['id'] === $customerId) {
            $request->session()->put(self::SESSION_KEY, ['id' => $customerId, 'via' => $current['via'] === 'dynamic_qr' ? 'dynamic_qr' : 'phone_otp', 'verified' => true]);
        }
    }

    public function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    /** @return array<string, mixed> what the till may show */
    public function cardPayload(Customer $customer, Store $store, ?array $identification = null): array
    {
        $balance = $this->ledger->availableBalance($customer->id, $store->country_id);
        $tier = $customer->loyaltyTier()->first();

        return [
            'id' => $customer->id,
            'masked_name' => Customer::maskName($customer->name),
            'masked_phone' => $this->maskPhone($customer->phone),
            'tier' => $tier && $tier->country_id === $store->country_id ? $tier->localizedName() : null,
            'tier_color' => $tier?->badge_color,
            'tier_multiplier' => $tier && $tier->country_id === $store->country_id ? (float) $tier->earn_multiplier : 1.0,
            'balance' => $balance,
            'member_number' => $customer->loyalty_member_number,
            'via' => $identification['via'] ?? 'phone',
            'verified' => (bool) ($identification['verified'] ?? false),
        ];
    }

    public function normalizePhone(string $phone, Store $store): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        $prefix = preg_replace('/\D/', '', (string) $store->country?->phone_prefix);
        if (str_starts_with($phone, '+')) {
            return '+'.$digits;
        }
        if (str_starts_with($digits, '00')) {
            return '+'.substr($digits, 2);
        }
        if ($prefix !== '' && str_starts_with($digits, $prefix) && strlen($digits) > strlen($prefix) + 6) {
            return '+'.$digits;
        }

        return '+'.$prefix.ltrim($digits, '0');
    }

    public static function maskPhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        return substr($phone, 0, 4).str_repeat('•', max(0, strlen($phone) - 7)).substr($phone, -3);
    }

    private function remember(Request $request, Customer $customer, string $via, bool $verified): void
    {
        $request->session()->put(self::SESSION_KEY, ['id' => $customer->id, 'via' => $via, 'verified' => $verified]);
    }
}
