<?php

namespace App\Http\Requests\Vendor;

use App\Models\FlashSale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Partner app API: create / update a vendor campaign proposal (M2-18).
 * Same rules as the partner web form (Partner\CampaignProposalController::validated) plus `action`.
 */
class CampaignProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'action' => ['nullable', 'in:draft,submit'],
            'title' => ['required', 'string', 'max:200'],
            'campaign_type' => ['required', Rule::in(FlashSale::CAMPAIGN_TYPES)],
            'proposed_start_at' => ['required', 'date', 'after:now'],
            'proposed_days' => ['required', 'integer', 'min:1', 'max:90'],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*.vendor_listing_id' => ['required', 'uuid'],
            'items.*.proposed_discount_type' => ['nullable', 'in:percent,amount'],
            'items.*.proposed_discount_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.max_quantity' => ['nullable', 'integer', 'min:1'],
            'fee_model' => ['required', 'in:fixed,percent_of_sales,both'],
            'fee_fixed_amount' => ['nullable', 'numeric', 'min:0'],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'needs_banner' => ['nullable', 'boolean'],
            'banner_pricing_model' => ['nullable', 'in:fixed_daily,fixed_weekly,fixed_monthly,cpm,cpc'],
            'banner_period' => ['nullable', 'in:weekly,monthly,campaign'],
            'paid_ad_slot_id' => ['nullable', 'exists:paid_ad_slots,id'],
            'banner_placement' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
