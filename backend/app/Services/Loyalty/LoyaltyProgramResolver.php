<?php

namespace App\Services\Loyalty;

use App\Models\Country;
use App\Models\Customer;
use App\Models\LoyaltyProgram;

/**
 * M1-02: finds the loyalty program of a country (by id, currency or the customer's own country).
 * Programs are seeded per country; a country without one has no loyalty (earn/redeem are skipped).
 */
class LoyaltyProgramResolver
{
    /** Programs are cached briefly so a long-running worker still sees an admin's edit within a minute. */
    private const CACHE_SECONDS = 60;

    /** @var array<string, LoyaltyProgram|null> */
    private array $byCountry = [];

    private int $cachedAt = 0;

    public function forCountryId(?string $countryId): ?LoyaltyProgram
    {
        if (! $countryId) {
            return null;
        }

        if (time() - $this->cachedAt > self::CACHE_SECONDS) {
            $this->byCountry = [];
            $this->cachedAt = time();
        }

        if (! array_key_exists($countryId, $this->byCountry)) {
            $this->byCountry[$countryId] = LoyaltyProgram::with('country')->where('country_id', $countryId)->first();
        }

        return $this->byCountry[$countryId];
    }

    public function forCurrency(?string $currency): ?LoyaltyProgram
    {
        if (! $currency) {
            return null;
        }

        $countryId = Country::where('currency_code', strtoupper($currency))->orderByDesc('is_launched')->orderByDesc('is_active')->value('id');

        return $this->forCountryId($countryId);
    }

    public function countryIdForCustomer(Customer $customer): ?string
    {
        if ($customer->country_id) {
            return $customer->country_id;
        }

        $currency = $customer->resolveCurrency();

        return $currency ? Country::where('currency_code', $currency)->orderByDesc('is_launched')->value('id') : null;
    }

    public function forCustomer(Customer $customer): ?LoyaltyProgram
    {
        return $this->forCountryId($this->countryIdForCustomer($customer));
    }

    /** Forget cached programs (after an admin edit in the same request). */
    public function flush(): void
    {
        $this->byCountry = [];
    }
}
