<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCustomAttribute extends Model
{
    public const TYPES = ['text', 'number', 'select', 'checkbox', 'notes'];

    /** Fixed body-measurement presets (label EN/AR), all numeric in cm. */
    public const PRESETS = [
        'length' => ['Length', 'الطول'],
        'width' => ['Width', 'العرض'],
        'chest' => ['Chest', 'الصدر'],
        'sleeve' => ['Sleeve', 'الكم'],
        'sleeve_from_neck' => ['Sleeve from neck', 'الكم من الرقبة'],
    ];

    /**
     * Arabic for common measurement labels, used when a field has no label_ar yet
     * (keys are lower-cased English labels).
     */
    public const LABEL_TRANSLATIONS = [
        'length' => 'الطول',
        'width' => 'العرض',
        'chest' => 'الصدر',
        'bust' => 'الصدر',
        'waist' => 'الخصر',
        'hip' => 'الورك',
        'hips' => 'الأرداف',
        'sleeve' => 'الكم',
        'sleeve length' => 'طول الكم',
        'sleeve from neck' => 'الكم من الرقبة',
        'shoulder' => 'الكتف',
        'shoulder width' => 'عرض الكتف',
        'neck' => 'الرقبة',
        'height' => 'الطول',
        'abaya length' => 'طول العباية',
        'tailoring notes' => 'ملاحظات التفصيل',
        'notes' => 'ملاحظات',
    ];

    use HasUuids;

    protected $fillable = [
        'product_id',
        'label',
        'label_ar',
        'type',
        'options',
        'unit',
        'is_required',
        'sort_order',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'options' => 'array',
        'sort_order' => 'integer',
    ];

    /**
     * Customer-facing definition used by every storefront payload (PDP,
     * product cards, cart) so the add-to-cart modal can render the right input.
     *
     * @return array{id: string, label: string, unit: ?string, type: string, options: array<int, string>, is_required: bool, sort_order: int}
     */
    public function toCustomerArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->localizedLabel(),
            'label_en' => $this->label,
            'label_ar' => $this->localizedLabel('ar'),
            'unit' => $this->unit,
            'type' => $this->type ?: 'text',
            'options' => array_values($this->options ?? []),
            'is_required' => (bool) $this->is_required,
            'sort_order' => (int) $this->sort_order,
        ];
    }

    /**
     * Label in $locale (default: the request locale): Arabic = label_ar, else a known
     * translation of the English label, else the label as entered.
     */
    public function localizedLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale !== 'ar') {
            return (string) $this->label;
        }

        return (string) ($this->label_ar
            ?: (self::LABEL_TRANSLATIONS[mb_strtolower(trim((string) $this->label))] ?? $this->label));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function cartItemValues(): HasMany
    {
        return $this->hasMany(CartItemCustomAttributeValue::class);
    }

    public function orderItemValues(): HasMany
    {
        return $this->hasMany(OrderItemCustomAttributeValue::class);
    }
}
