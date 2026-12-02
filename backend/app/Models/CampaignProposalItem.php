<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignProposalItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'campaign_proposal_id', 'vendor_listing_id', 'proposed_price', 'proposed_discount_type', 'proposed_discount_value',
        'quantity_offer_snapshot', 'max_quantity',
    ];

    protected function casts(): array
    {
        return [
            'proposed_price' => 'decimal:2',
            'proposed_discount_value' => 'decimal:2',
            'quantity_offer_snapshot' => 'array',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(CampaignProposal::class, 'campaign_proposal_id');
    }

    public function vendorListing(): BelongsTo
    {
        return $this->belongsTo(VendorListing::class);
    }
}
