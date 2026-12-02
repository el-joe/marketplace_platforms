<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use App\Enums\Gender;
use App\Enums\WalletOwnerType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Customer extends Authenticatable implements JWTSubject
{
    use HasUuids, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'phone',
        'phone_verified_at',
        'password',
        'country_id',
        'status',
        'locale',
        'marketing_email_enabled',
        'marketing_sms_enabled',
        'marketing_whatsapp_enabled',
        'push_notifications_enabled',
        'avatar_path',
        'date_of_birth',
        'gender',
        'nationality',
        'is_tourist',
        'last_login_at',
        'last_login_ip',
        'total_orders',
        'total_spent',
        'referral_code',
        'referred_by',
        'loyalty_points',
        'loyalty_points_pending',
        'loyalty_qualifying_points',
        'loyalty_tier_id',
        'loyalty_member_since',
        'loyalty_member_number',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'date_of_birth' => 'date',
            'is_tourist' => 'boolean',
            'loyalty_points' => 'decimal:2',
            'loyalty_points_pending' => 'decimal:2',
            'loyalty_qualifying_points' => 'decimal:2',
            'loyalty_member_since' => 'datetime',
            'total_spent' => 'decimal:2',
            'password' => 'hashed',
            'status' => CustomerStatus::class,
            'gender' => Gender::class,
            'marketing_email_enabled' => 'boolean',
            'marketing_sms_enabled' => 'boolean',
            'marketing_whatsapp_enabled' => 'boolean',
            'push_notifications_enabled' => 'boolean',
        ];
    }

    // ── JWTSubject ────────────────────────────────────────────────────────────

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'guard' => 'customer',
            'country_id' => $this->country_id ?? null,
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Customer::class, 'referred_by');
    }

    public function addresses(): MorphMany
    {
        return $this->morphMany(Address::class, 'addressable');
    }

    /**
     * The customer's currency for wallet/payment purposes. Falls back, in order,
     * to: the default (or first) address's country, then the platform's
     * active/launched default country — mirrors Country::resolveSiteCode()'s
     * fallback chain, so a customer is never blocked purely for lacking
     * country/address data.
     */
    public function resolveCurrency(): ?string
    {
        $this->loadMissing('country');
        if ($this->country?->currency_code) {
            return $this->country->currency_code;
        }

        $address = $this->addresses()
            ->with('country')
            ->orderByDesc('is_default')
            ->first();

        if ($address?->country?->currency_code) {
            return $address->country->currency_code;
        }

        return Country::where('is_active', true)
            ->where('is_launched', true)
            ->value('currency_code');
    }

    /** M1-02: current loyalty tier (recalculated from 12-month qualifying points; spending never lowers it). */
    public function loyaltyTier(): BelongsTo
    {
        return $this->belongsTo(LoyaltyTier::class);
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function storeSales(): HasMany
    {
        return $this->hasMany(StoreSale::class);
    }

    public function receivers(): HasMany
    {
        return $this->hasMany(CustomerReceiver::class);
    }

    public function otpTokens(): HasMany
    {
        return $this->hasMany(CustomerOtpToken::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'model');
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'requester_user_id');
    }

    public function classifiedListings(): MorphMany
    {
        return $this->morphMany(ClassifiedListing::class, 'seller');
    }

    public function classifiedInquiries(): HasMany
    {
        return $this->hasMany(ClassifiedInquiry::class);
    }

    public function customerContracts(): HasMany
    {
        return $this->hasMany(CustomerContract::class);
    }

    public function travelBookings(): HasMany
    {
        return $this->hasMany(TravelBooking::class);
    }

    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class, 'owner_id')->where('owner_type', WalletOwnerType::Customer);
    }

    public function customerWallet(): HasOne
    {
        return $this->hasOne(CustomerWallet::class, 'customer_id');
    }

    public function warrantyClaims(): HasMany
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    public function purchasedGiftCards(): HasMany
    {
        return $this->hasMany(GiftCard::class, 'purchased_by_customer_id');
    }

    public function notifications(): MorphMany
    {
        return $this->morphMany(Notification::class, 'notifiable');
    }

    public function deviceTokens(): MorphMany
    {
        return $this->morphMany(DeviceToken::class, 'tokenable');
    }

    /**
     * Privacy-masked display name (e.g. "Sarah A.") derived from the single
     * `name` column — customers only have one name field, not first/last.
     */
    public function maskedName(): ?string
    {
        return static::maskName($this->name);
    }

    public static function maskName(?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        $parts = preg_split('/\s+/', $name);
        $first = $parts[0];
        $last = count($parts) > 1 ? end($parts) : null;

        return trim($first.' '.($last ? strtoupper(substr($last, 0, 1)).'.' : ''));
    }
}
