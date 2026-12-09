<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;

class ShippingMethod extends Model
{
    use HasUuids;
    use SoftDeletes; // M2-25: deletes go to the admin trash bin

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'name',
        'code',
        'description',
        'min_delivery_days',
        'max_delivery_days',
        'is_active',
        'badge_label_en',
        'badge_label_ar',
        'badge_color_hex',
        'badge_text_color_hex',
        'badge_icon_color_hex',
        'badge_image_path',
        'badge_show_delivery_time',
        'badge_delivery_text_en',
        'badge_delivery_text_ar',
        'badge_icon',
        'is_express_type',
        'show_estimated_price',
        'display_priority',
        'order_cutoff_time',
        'handling_time_hours',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_express_type' => 'boolean',
        'show_estimated_price' => 'boolean',
        'badge_show_delivery_time' => 'boolean',
        'min_delivery_days' => 'integer',
        'max_delivery_days' => 'integer',
        'display_priority' => 'integer',
        'handling_time_hours' => 'integer',
        'order_cutoff_time' => 'string',
    ];

    /** Min delivery days plus an offer's made-to-order preparation days (null when the method has no min). */
    public function minDaysWith(?int $preparationDays): ?int
    {
        return $this->min_delivery_days === null ? null : $this->min_delivery_days + (int) $preparationDays;
    }

    /** Max delivery days plus an offer's made-to-order preparation days (null when the method has no max). */
    public function maxDaysWith(?int $preparationDays): ?int
    {
        return $this->max_delivery_days === null ? null : $this->max_delivery_days + (int) $preparationDays;
    }

    /** Delivery text for the card badge; falls back to the badge label when empty. */
    public function getBadgeDeliveryTextResolvedArAttribute(): ?string
    {
        return $this->badge_delivery_text_ar ?: $this->badge_label_ar;
    }

    public function getBadgeDeliveryTextResolvedEnAttribute(): ?string
    {
        return $this->badge_delivery_text_en ?: $this->badge_label_en;
    }

    public function displayLabel(string $locale): string
    {
        $key = $locale === 'ar' ? 'badge_label_ar' : 'badge_label_en';

        return (string) ($this->{$key} ?: $this->name);
    }

    /**
     * Method name for admin screens: the stored name in English; in Arabic the Arabic badge label,
     * then the built-in translation for the method code, then the stored name.
     */
    public function localizedName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale !== 'ar') {
            return (string) $this->name;
        }

        $translationKey = 'admin.shipping_method_names.'.$this->code;

        return (string) ($this->badge_label_ar
            ?: (Lang::has($translationKey, $locale) ? __($translationKey, [], $locale) : $this->name));
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }

    public function shippingRates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }

    public function countrySettings(): HasMany
    {
        return $this->hasMany(CountryShippingSetting::class);
    }

    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class);
    }

    public function categoryShippingMethods(): HasMany
    {
        return $this->hasMany(CategoryShippingMethod::class);
    }

    public function getBadgeImageUrlAttribute(): ?string
    {
        if (! $this->badge_image_path) {
            return null;
        }

        return Storage::disk('public')->url($this->badge_image_path);
    }

    /**
     * Compute the latest estimated delivery date from now.
     * Uses max_delivery_days + handling_time_hours + order_cutoff_time.
     * Returns a Carbon date (not datetime) for storage in estimated_delivery_date.
     */
    public function computeEstimatedDeliveryDate(string $timezone = 'UTC'): Carbon
    {
        $now = Carbon::now($timezone);

        // Check if order cutoff has passed today
        $cutoffPassed = false;
        if ($this->order_cutoff_time) {
            $cutoff = Carbon::parse($now->toDateString().' '.$this->order_cutoff_time, $timezone);
            $cutoffPassed = $now->greaterThan($cutoff);
        }

        $maxDays = (int) ($this->max_delivery_days ?? 3) + ($cutoffPassed ? 1 : 0);

        // Handling time brings us to when vendor hands over to carrier
        $readyAt = $now->copy()->addHours((int) ($this->handling_time_hours ?? 24));

        // Estimated delivery = ready time + transit days
        return $readyAt->copy()->addDays($maxDays)->startOfDay();
    }

    /**
     * Human-readable delivery window string for display in the modal.
     * e.g. "2–5 days · arrives by Tue, Aug 20"
     */
    public function deliveryWindowLabel(string $timezone = 'UTC'): string
    {
        $now = Carbon::now($timezone);

        $cutoffPassed = false;
        if ($this->order_cutoff_time) {
            $cutoff = Carbon::parse($now->toDateString().' '.$this->order_cutoff_time, $timezone);
            $cutoffPassed = $now->greaterThan($cutoff);
        }

        $minDays = (int) ($this->min_delivery_days ?? 1) + ($cutoffPassed ? 1 : 0);
        $maxDays = (int) ($this->max_delivery_days ?? 3) + ($cutoffPassed ? 1 : 0);

        $readyAt = $now->copy()->addHours((int) ($this->handling_time_hours ?? 24));
        $latestAt = $readyAt->copy()->addDays($maxDays)->startOfDay();

        if ($minDays === $maxDays) {
            return "{$maxDays} days · arrives by ".$latestAt->format('D, M j');
        }

        return "{$minDays}–{$maxDays} days · arrives by ".$latestAt->format('D, M j');
    }

    /** Name in the panel language: in Arabic the badge label, else the standard name for this code, else `name`. */
    public function displayName(): string
    {
        if (app()->getLocale() !== 'ar') {
            return (string) $this->name;
        }
        if (filled($this->badge_label_ar)) {
            return $this->badge_label_ar;
        }
        $key = 'shipping_method_names.'.$this->code;

        return Lang::has($key) ? __($key) : (string) $this->name;
    }
}
