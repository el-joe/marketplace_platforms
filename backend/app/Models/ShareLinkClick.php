<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * M2-22 / M2-20: one click or scan of a share link / barcode (vendor product link, classified barcode, Nawy promo
 * link). Statistics only: attribution at checkout reads the cache (ProductLinkAttributionService, PromoAttributionService).
 */
class ShareLinkClick extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'subject_type', 'subject_id', 'owner_type', 'owner_id', 'country_id', 'category_type', 'category_id',
        'channel', 'platform_promo_link_id', 'session_id_hash',
    ];

    /** Record a click; the session id is stored hashed only. */
    public static function record(array $attributes, ?string $sessionId = null): self
    {
        return static::create($attributes + [
            'session_id_hash' => $sessionId ? hash('sha256', $sessionId) : null,
        ]);
    }
}
