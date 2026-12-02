<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * M1-01: a product added to the cart from the Nawy Options upsell strip (report only).
 */
class CartUpsellEvent extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'country_id',
        'admin_listing_id',
        'customer_id',
        'session_id',
        'event',
    ];
}
