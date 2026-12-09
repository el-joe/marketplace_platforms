<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Client item 7: allow / block a payment gateway for one cart-line sub-type (optionally narrowed to a category
 * subtree and / or a country). Semantics live in PaymentGatewayRuleService.
 */
class PaymentGatewayRule extends Model
{
    use HasUuids;

    public const SCOPE_NAWY_OPTIONS = 'nawy_options';

    public const SCOPE_GLOBAL = 'global';

    public const SCOPE_VENDOR = 'vendor';

    public const SCOPE_MARKETER = 'marketer';

    public const SCOPES = [self::SCOPE_NAWY_OPTIONS, self::SCOPE_GLOBAL, self::SCOPE_VENDOR, self::SCOPE_MARKETER];

    protected $fillable = ['payment_gateway_id', 'scope', 'category_id', 'country_id', 'is_allowed'];

    protected $casts = ['is_allowed' => 'boolean'];

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_gateway_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
