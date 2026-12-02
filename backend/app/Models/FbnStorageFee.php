<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use App\Enums\FbnStorageFeeStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FbnStorageFee extends Model
{
    use HasUuids;

    protected $table = 'fbn_storage_fees';

    protected $fillable = [
        'vendor_id',
        'warehouse_inventory_id',
        'month',
        'units_stored',
        'declared_weight_grams',
        'volumetric_weight_grams',
        'chargeable_weight_grams',
        'free_days_applied',
        'days_in_storage',
        'stored_since',
        'within_free_period',
        'rate_per_unit',
        'total_fee',
        'currency',
        'status',
        'payout_id',
        'invoiced_at',
        'paid_at',
    ];

    /** @var int Base currency unit (BIGINT) for money fields renamed in this model */
    protected $casts = [
        'status' => FbnStorageFeeStatus::class,
        'month' => 'date',
        'units_stored' => 'integer',
        'stored_since' => 'date',
        'within_free_period' => 'boolean',
        'invoiced_at' => 'datetime',
        'paid_at' => 'datetime',
        'rate_per_unit' => DecimalMoney::class,
        'total_fee' => DecimalMoney::class,
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** The vendor payout that deducted this fee (see GenerateVendorPayoutsJob). */
    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function warehouseInventory(): BelongsTo
    {
        return $this->belongsTo(WarehouseInventory::class, 'warehouse_inventory_id');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', FbnStorageFeeStatus::Pending);
    }

    public function scopeInvoiced($query)
    {
        return $query->where('status', FbnStorageFeeStatus::Invoiced);
    }

    public function scopePaid($query)
    {
        return $query->where('status', FbnStorageFeeStatus::Paid);
    }

    public function scopeForMonth($query, string $month)
    {
        return $query->whereDate('month', $month);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function statusColor(): string
    {
        return match ($this->status) {
            FbnStorageFeeStatus::Pending => 'warning',
            FbnStorageFeeStatus::Invoiced => 'primary',
            FbnStorageFeeStatus::Paid => 'success',
            default => 'secondary',
        };
    }

    public function totalFormatted(): string
    {
        return number_format($this->total_fee, 2).' '.$this->currency;
    }

    public function monthLabel(): string
    {
        return $this->month?->translatedFormat('F Y') ?? '—';
    }
}
