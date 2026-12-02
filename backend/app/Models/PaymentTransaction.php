<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use App\Enums\PaymentTransactionStatus;
use App\Enums\PaymentTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

class PaymentTransaction extends Model
{
    // UUID is supplied by the payment gateway — do NOT auto-generate.
    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'amount' => DecimalMoney::class,
            'gateway_amount' => DecimalMoney::class,
            'gateway_fee' => DecimalMoney::class,
            'raw_request' => 'array',
            'raw_response' => 'array',
            'processed_at' => 'datetime',
            'proof_uploaded_at' => 'datetime',
            'status' => PaymentTransactionStatus::class,
            'type' => PaymentTransactionType::class,
        ];
    }

    protected $fillable = [
        'id',
        'order_id',
        'customer_id',
        'type',
        'gateway',
        'gateway_transaction_id',
        'idempotency_key',
        'amount',
        'currency',
        'gateway_amount',
        'gateway_currency',
        'exchange_rate',
        'gateway_fee',
        'status',
        'failure_code',
        'failure_message',
        'raw_request',
        'raw_response',
        'proof_file_path',
        'proof_uploaded_at',
        'note',
        'processed_at',
    ];

    /** Translated gateway name for admin screens, reusing the existing gateway / payment-method labels. */
    public static function gatewayLabel(?string $gateway): string
    {
        if ($gateway === null || $gateway === '') {
            return '—';
        }

        foreach (['admin.transactions.gateway_'.$gateway, 'admin.orders.payment_'.$gateway] as $key) {
            if (Lang::has($key)) {
                return __($key);
            }
        }

        return Str::headline($gateway);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'original_transaction_id');
    }
}
