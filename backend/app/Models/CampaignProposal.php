<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A vendor's proposal for its own campaign (client note M2-18). Accepted proposals create a draft campaign
 * (flash_sales.origin = vendor_proposal) scoped to the vendor.
 */
class CampaignProposal extends Model
{
    use HasUuids;

    public const STATUSES = ['draft', 'submitted', 'under_review', 'changes_requested', 'accepted', 'rejected', 'withdrawn'];

    /** Statuses in which the vendor may still edit and (re)submit. */
    public const VENDOR_EDITABLE = ['draft', 'changes_requested'];

    /** Statuses the admin acts on. */
    public const ADMIN_REVIEWABLE = ['submitted', 'under_review'];

    protected $fillable = [
        'vendor_id', 'country_id', 'currency', 'status', 'title', 'campaign_type', 'proposed_start_at', 'proposed_days',
        'fee_model', 'fee_fixed_amount', 'fee_percent', 'needs_banner', 'banner_pricing_model', 'banner_period',
        'banner_placement', 'paid_ad_slot_id', 'notes', 'admin_reply', 'reviewed_by_admin_id', 'submitted_at',
        'reviewed_at', 'flash_sale_id', 'paid_ad_booking_id',
    ];

    protected function casts(): array
    {
        return [
            'proposed_start_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'fee_fixed_amount' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'needs_banner' => 'boolean',
            'proposed_days' => 'integer',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function flashSale(): BelongsTo
    {
        return $this->belongsTo(FlashSale::class);
    }

    public function adSlot(): BelongsTo
    {
        return $this->belongsTo(PaidAdSlot::class, 'paid_ad_slot_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CampaignProposalItem::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CampaignProposalMessage::class)->orderBy('created_at');
    }

    public function fees(): HasMany
    {
        return $this->hasMany(CampaignProposalFee::class);
    }

    public function chargesFixedFee(): bool
    {
        return in_array($this->fee_model, ['fixed', 'both'], true) && (float) $this->fee_fixed_amount > 0;
    }

    public function chargesPercentFee(): bool
    {
        return in_array($this->fee_model, ['percent_of_sales', 'both'], true) && (float) $this->fee_percent > 0;
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'accepted' => 'success',
            'rejected', 'withdrawn' => 'danger',
            'changes_requested' => 'warning',
            'submitted', 'under_review' => 'primary',
            default => 'gray',
        };
    }
}
