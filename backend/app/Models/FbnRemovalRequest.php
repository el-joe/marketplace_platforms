<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A vendor's request to withdraw stock from a Nawy FBN warehouse. The quantity is reserved on the warehouse row while
 * the request is open; completing it removes the stock and charges the quoted removal fee (wallet or next payout).
 */
class FbnRemovalRequest extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_COMPLETED, self::STATUS_CANCELLED];

    public const PAY_DEDUCT = 'deduct_from_payout';

    public const PAY_NOW = 'pay_now';

    public const PAYMENT_METHODS = [self::PAY_DEDUCT, self::PAY_NOW];

    public const FEE_NONE = 'none';

    public const FEE_PENDING = 'pending';

    public const FEE_DEDUCTED = 'deducted';

    public const FEE_PAID = 'paid';

    protected $fillable = [
        'request_number', 'vendor_id', 'vendor_listing_id', 'warehouse_id', 'warehouse_inventory_id', 'quantity', 'status',
        'payment_method', 'fee_basis', 'fee_rate', 'fee_amount', 'currency', 'fee_status', 'fee_settlement',
        'wallet_transaction_id', 'payout_id', 'fee_charged_at', 'fee_deducted_at', 'delivery_address', 'contact_phone',
        'vendor_notes', 'rejection_reason', 'admin_notes', 'approved_by_admin_id', 'approved_at', 'rejected_by_admin_id',
        'rejected_at', 'completed_by_admin_id', 'completed_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'fee_rate' => DecimalMoney::class,
            'fee_amount' => DecimalMoney::class,
            'fee_charged_at' => 'datetime',
            'fee_deducted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->request_number)) {
                $year = now()->year;
                $seq = self::where('request_number', 'like', "FBR-{$year}-%")->count() + 1;
                $model->request_number = 'FBR-'.$year.'-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            }
        });
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function vendorListing(): BelongsTo
    {
        return $this->belongsTo(VendorListing::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function warehouseInventory(): BelongsTo
    {
        return $this->belongsTo(WarehouseInventory::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED], true);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_APPROVED => 'primary',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_REJECTED => 'danger',
            default => 'secondary',
        };
    }
}
