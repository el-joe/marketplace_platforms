<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A fee owed by a vendor for an accepted campaign proposal (client note M2-18):
 *  - kind fixed: the fixed fee, charged on acceptance (wallet, else the next payout statement);
 *  - kind percent: % of the campaign sales after discount of one completed sub-order.
 * status pending → paid (settlement wallet | payout_deduction) or voided.
 */
class CampaignProposalFee extends Model
{
    use HasUuids;

    protected $fillable = [
        'campaign_proposal_id', 'vendor_id', 'currency', 'kind', 'sub_order_id', 'base_amount', 'amount', 'status',
        'settlement', 'wallet_transaction_id', 'payout_id', 'settled_at',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'settled_at' => 'datetime',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(CampaignProposal::class, 'campaign_proposal_id');
    }
}
