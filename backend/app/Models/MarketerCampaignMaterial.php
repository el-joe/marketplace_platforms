<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * M2-01: a ready-made ad material (image, video, caption, file) a vendor attaches to a pool offer.
 */
class MarketerCampaignMaterial extends Model
{
    use HasUuids;

    public const TYPES = ['image', 'video', 'text', 'file'];

    protected $fillable = ['marketer_campaign_id', 'type', 'path', 'caption_ar', 'caption_en', 'sort_order'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketerCampaign::class, 'marketer_campaign_id');
    }

    public function url(): ?string
    {
        return $this->path ? Storage::disk('public')->url($this->path) : null;
    }
}
