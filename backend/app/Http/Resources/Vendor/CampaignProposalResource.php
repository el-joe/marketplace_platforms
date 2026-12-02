<?php

namespace App\Http\Resources\Vendor;

use App\Models\CampaignProposal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Partner app API: a vendor campaign proposal (M2-18). Items, messages and fees only when loaded (detail).
 *
 * @mixin CampaignProposal
 */
class CampaignProposalResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status,
            'campaign_type' => $this->campaign_type,
            'currency' => $this->currency,
            'proposed_start_at' => $this->proposed_start_at?->toIso8601String(),
            'proposed_days' => $this->proposed_days,
            'fee_model' => $this->fee_model,
            'fee_fixed_amount' => $this->fee_fixed_amount !== null ? (float) $this->fee_fixed_amount : null,
            'fee_percent' => $this->fee_percent !== null ? (float) $this->fee_percent : null,
            'needs_banner' => (bool) $this->needs_banner,
            'banner_pricing_model' => $this->banner_pricing_model,
            'banner_period' => $this->banner_period,
            'banner_placement' => $this->banner_placement,
            'paid_ad_slot_id' => $this->paid_ad_slot_id,
            'ad_slot' => $this->whenLoaded('adSlot', fn () => $this->adSlot ? ['id' => $this->adSlot->id, 'name' => $this->adSlot->name, 'name_ar' => $this->adSlot->name_ar] : null),
            'notes' => $this->notes,
            'admin_reply' => $this->admin_reply,
            'items_count' => $this->items_count ?? ($this->relationLoaded('items') ? $this->items->count() : null),
            'is_editable' => in_array($this->status, CampaignProposal::VENDOR_EDITABLE, true),
            'can_withdraw' => ! in_array($this->status, ['accepted', 'rejected', 'withdrawn'], true),
            'flash_sale' => $this->whenLoaded('flashSale', fn () => $this->flashSale ? ['id' => $this->flashSale->id, 'name_en' => $this->flashSale->name_en, 'name_ar' => $this->flashSale->name_ar] : null),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(function ($item) {
                $listing = $item->vendorListing;
                $product = $listing?->productVariant?->product;

                return [
                    'id' => $item->id,
                    'vendor_listing_id' => $item->vendor_listing_id,
                    'name_en' => $product?->name_en,
                    'name_ar' => $product?->name_ar,
                    'sku' => $listing?->vendor_sku,
                    'regular_price' => $listing ? (float) $listing->price : null,
                    'currency' => $listing?->currency,
                    'proposed_discount_type' => $item->proposed_discount_type,
                    'proposed_discount_value' => $item->proposed_discount_value !== null ? (float) $item->proposed_discount_value : null,
                    'proposed_price' => $item->proposed_price !== null ? (float) $item->proposed_price : null,
                    'max_quantity' => $item->max_quantity,
                    'quantity_offer_labels' => collect($item->quantity_offer_snapshot ?? [])->pluck('label')->filter()->values()->all(),
                ];
            })->values()->all()),
            'messages' => $this->whenLoaded('messages', fn () => $this->messages->map(fn ($message) => [
                'id' => $message->id,
                'author_type' => $message->author_type,
                'body' => $message->body,
                'created_at' => $message->created_at?->toIso8601String(),
            ])->values()->all()),
            'fees' => $this->whenLoaded('fees', fn () => $this->fees->map(fn ($fee) => [
                'kind' => $fee->kind,
                'amount' => (float) $fee->amount,
                'currency' => $fee->currency,
                'status' => $fee->status,
            ])->values()->all()),
        ];
    }
}
