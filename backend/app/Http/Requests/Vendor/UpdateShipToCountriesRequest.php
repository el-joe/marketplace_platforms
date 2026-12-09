<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Client item 8: destination countries a vendor ships to. Shared by the partner profile and the admin
 * vendor page; who may call it is decided by each route's permission middleware.
 */
class UpdateShipToCountriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'ship_to_country_ids' => ['nullable', 'array'],
            'ship_to_country_ids.*' => ['string', Rule::exists('countries', 'id')->where('is_active', true)],
        ];
    }

    /**
     * Selected countries without the vendor's own country (always implied), or null when domestic only.
     *
     * @return list<string>|null
     */
    public function shipToCountryIdsExcluding(?string $ownCountryId): ?array
    {
        $ids = array_values(array_diff(array_unique($this->validated('ship_to_country_ids') ?? []), [$ownCountryId]));

        return $ids === [] ? null : $ids;
    }
}
