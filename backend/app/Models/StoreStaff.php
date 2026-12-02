<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

/**
 * M1-02: a cashier / supervisor / store manager. Signs in on the pos. subdomain (guard `store_staff`).
 * Capabilities come from the role (see CAPABILITIES); a cashier action that needs more asks for a supervisor PIN.
 */
class StoreStaff extends Authenticatable
{
    use HasUuids;

    protected $table = 'store_staff';

    public const ROLE_CASHIER = 'cashier';

    public const ROLE_SUPERVISOR = 'supervisor';

    public const ROLE_MANAGER = 'manager';

    public const ROLES = [self::ROLE_CASHIER, self::ROLE_SUPERVISOR, self::ROLE_MANAGER];

    /** @var array<string, array<int, string>> */
    public const CAPABILITIES = [
        self::ROLE_CASHIER => ['pos.sell', 'pos.shift_close'],
        self::ROLE_SUPERVISOR => ['pos.sell', 'pos.shift_close', 'pos.refund', 'pos.void', 'pos.manual_line', 'pos.override_price'],
        self::ROLE_MANAGER => ['pos.sell', 'pos.shift_close', 'pos.refund', 'pos.void', 'pos.manual_line', 'pos.override_price', 'pos.reports'],
    ];

    protected $fillable = ['name', 'phone', 'email', 'password', 'pin_hash', 'role', 'status', 'locale', 'last_login_at'];

    protected $hidden = ['password', 'pin_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class, 'store_staff_store');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canDo(string $capability): bool
    {
        return in_array($capability, self::CAPABILITIES[$this->role] ?? [], true);
    }

    public function setPin(?string $pin): void
    {
        $this->pin_hash = $pin ? Hash::make($pin) : null;
    }

    public function checkPin(string $pin): bool
    {
        return $this->pin_hash !== null && Hash::check($pin, $this->pin_hash);
    }
}
