<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use App\Enums\Gender;
use App\Enums\PayoutSchedule;
use App\Enums\VendorBusinessType;
use App\Enums\VendorCommissionDiscountType;
use App\Enums\VendorGlobalStatus;
use App\Enums\VendorType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class Vendor extends Model
{
    use HasFactory, HasUuids/* , SoftDeletes */ ;
    use Notifiable;

    protected static function booted(): void
    {
        static::deleting(function (self $vendor) {
            $vendor->ownedShippingCompanies()->update(['owner_vendor_id' => null]);
        });
    }

    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'phone',
        'phone_verified_at',
        'gender',
        'password',
        'store_name',
        'store_slug',
        'store_description',
        'store_description_ar',
        'specialization_en',
        'specialization_ar',
        'product_as_described_pct',
        'business_name',
        'business_type',
        'business_registration_number',
        'tax_id',
        'contact_email',
        'contact_phone',
        'whatsapp_number',
        'business_address_id',
        'commission_rate',
        'default_warehouse_id',
        'payout_schedule',
        'payout_hold_active',
        'payout_hold_reason',
        'store_rating_avg',
        'store_rating_count',
        'total_sales',
        'total_orders',
        'return_rate_pct',
        'cancellation_rate_pct',
        'sla_compliance_pct',
        'strikes_count',
        'country_id',
        'ship_to_country_ids',
        // 'status',
        'last_login_at',
        'last_login_ip',
        'approved_at',
        'approved_by_admin_id',
        'avatar',
        'global_status',
        'vendor_type',
        'onboarding_completed_at',
        'rejection_reason',
        'account_manager_admin_id',
        'warranty_months',
        'easy_returns_enabled',
        'secure_payments_enabled',
        'external_api_enabled',
        'can_edit_size_guides',
        'loyalty_instore_enabled',
        'qr_code_path',
        'commission_discount_type',
        'commission_discount_flat',
        'commission_discount_percentage',
        'commission_discount_notes',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'ship_to_country_ids' => 'array',
            'approved_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'payout_hold_active' => 'boolean',
            'store_rating_avg' => 'float',
            'total_sales' => DecimalMoney::class,
            'return_rate_pct' => 'float',
            'cancellation_rate_pct' => 'float',
            'strikes_count' => 'integer',
            'product_as_described_pct' => 'integer',
            'global_status' => VendorGlobalStatus::class,
            'vendor_type' => VendorType::class,
            'business_type' => VendorBusinessType::class,
            'payout_schedule' => PayoutSchedule::class,
            'warranty_months' => 'integer',
            'easy_returns_enabled' => 'boolean',
            'secure_payments_enabled' => 'boolean',
            'external_api_enabled' => 'boolean',
            'can_edit_size_guides' => 'boolean',
            'loyalty_instore_enabled' => 'boolean',
            'commission_discount_type' => VendorCommissionDiscountType::class,
            'commission_discount_flat' => 'integer',
            'commission_discount_percentage' => 'float',
        ];
    }

    public function isProductVendor(): bool
    {
        return $this->vendor_type === VendorType::ProductVendor;
    }

    public function isClassifiedVendor(): bool
    {
        return $this->vendor_type === VendorType::ClassifiedVendor;
    }

    /**
     * Apply this vendor's admin-granted commission discount to a gross
     * commission amount (platform base currency units, BIGINT). Never
     * discounts below zero.
     */
    public function applyCommissionDiscount(int|float $grossCommission): int|float
    {
        $discount = match ($this->commission_discount_type) {
            VendorCommissionDiscountType::Flat => min($this->commission_discount_flat, $grossCommission),
            VendorCommissionDiscountType::Percentage => is_int($grossCommission)
                ? (int) floor($grossCommission * $this->commission_discount_percentage / 100)
                : floor($grossCommission * $this->commission_discount_percentage / 100 * 10000) / 10000,
            default => 0,
        };

        $net = max(0, round($grossCommission - $discount, 4));

        return floor($net) == $net ? (int) $net : $net;
    }

    public function getPositiveRatingPctAttribute(): ?int
    {
        return $this->store_rating_avg > 0 ? (int) round(($this->store_rating_avg / 5) * 100) : null;
    }

    public function getPartnerYearsAttribute(): ?int
    {
        return $this->created_at?->diffInYears(now());
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Client item 8: destination countries the vendor ships to. Own country is always included.
     *
     * @return list<string>
     */
    public function shipToCountryIds(): array
    {
        return array_values(array_unique(array_filter([$this->country_id, ...($this->ship_to_country_ids ?? [])])));
    }

    public function shipsTo(string $countryId): bool
    {
        return in_array($countryId, $this->shipToCountryIds(), true);
    }

    public function businessAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'business_address_id');
    }

    public function defaultWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'default_warehouse_id');
    }

    public function approvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by_admin_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VendorDocument::class);
    }

    public function strikes(): HasMany
    {
        return $this->hasMany(VendorStrike::class);
    }

    public function activeStrikes(): HasMany
    {
        return $this->hasMany(VendorStrike::class)->where('is_active', true);
    }

    public function vendorAdmins(): HasMany
    {
        return $this->hasMany(VendorAdmin::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(VendorContract::class);
    }

    public function categoryEnrollments(): HasMany
    {
        return $this->hasMany(VendorCategoryEnrollment::class);
    }

    public function vendorContracts(): HasMany
    {
        return $this->hasMany(VendorContract::class);
    }

    public function accountManagerAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'account_manager_admin_id');
    }

    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class);
    }

    public function acquisitionCommissions(): HasMany
    {
        return $this->hasMany(VendorAcquisitionCommission::class);
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class, 'owner_vendor_id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(VendorListing::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(VendorBankAccount::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function cityShippingSurcharges(): HasMany
    {
        return $this->hasMany(VendorCityShippingSurcharge::class);
    }

    /** FBM (vendor-owned shipping) — shipping companies this vendor added privately. */
    public function ownedShippingCompanies(): HasMany
    {
        return $this->hasMany(ShippingCompany::class, 'owner_vendor_id');
    }

    /** FBM (vendor-owned shipping) — payment gateways this vendor has toggled at checkout. */
    public function paymentMethods(): HasMany
    {
        return $this->hasMany(VendorPaymentMethod::class);
    }

    public function addresses(): MorphMany
    {
        return $this->morphMany(Address::class, 'addressable');
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'model');
    }

    public function notifications(): MorphMany
    {
        return $this->morphMany(Notification::class, 'notifiable');
    }

    public function classifiedListings(): MorphMany
    {
        return $this->morphMany(ClassifiedListing::class, 'seller');
    }

    public function sectionLocks(): HasMany
    {
        return $this->hasMany(VendorSectionLock::class);
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(VendorChangeRequest::class);
    }

    public function campaignsAsVendor(): HasMany
    {
        return $this->hasMany(MarketerCampaign::class);
    }
}
