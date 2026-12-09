<?php

namespace App\Services\Pos;

use App\Models\Customer;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\VendorAdmin;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * M1-02: one-time code sent to the customer's phone (WhatsApp) so a phone-identified customer can spend points,
 * or earn on a large sale. 6 digits, 5 minutes, `pos_otp_max_attempts` wrong tries (default 5) then locked.
 */
class PosOtpService
{
    private const TTL_MINUTES = 5;

    public function send(Customer $customer, Store $store, StoreStaff|VendorAdmin $staff): void
    {
        $key = $this->key($staff, $customer);
        $previous = Cache::get($key);
        if ($previous && ($previous['locked'] ?? false)) {
            throw ValidationException::withMessages(['otp' => __('pos.errors.otp_locked')]);
        }
        if ($previous && now()->timestamp - ($previous['sent_at'] ?? 0) < 30) {
            throw ValidationException::withMessages(['otp' => __('pos.errors.otp_wait')]);
        }

        $code = (string) random_int(100000, 999999);
        Cache::put($key, ['hash' => Hash::make($code), 'attempts' => 0, 'locked' => false, 'sent_at' => now()->timestamp], now()->addMinutes(self::TTL_MINUTES));

        app(WhatsAppService::class)->send((string) $customer->phone, __('pos.otp.message', [
            'code' => $code,
            'store' => $store->localizedName($customer->locale ?: null),
            'minutes' => self::TTL_MINUTES,
        ], $customer->locale ?: null));
    }

    public function verify(Customer $customer, StoreStaff|VendorAdmin $staff, string $code): void
    {
        $key = $this->key($staff, $customer);
        $state = Cache::get($key);
        if (! $state) {
            throw ValidationException::withMessages(['otp' => __('pos.errors.otp_expired')]);
        }
        if ($state['locked']) {
            throw ValidationException::withMessages(['otp' => __('pos.errors.otp_locked')]);
        }

        if (! Hash::check(trim($code), $state['hash'])) {
            $state['attempts']++;
            $max = max(1, (int) setting('pos_otp_max_attempts', 5));
            $state['locked'] = $state['attempts'] >= $max;
            Cache::put($key, $state, now()->addMinutes(self::TTL_MINUTES));
            throw ValidationException::withMessages(['otp' => $state['locked']
                ? __('pos.errors.otp_locked')
                : __('pos.errors.otp_wrong', ['left' => $max - $state['attempts']])]);
        }

        Cache::forget($key);
    }

    private function key(StoreStaff|VendorAdmin $staff, Customer $customer): string
    {
        return 'pos-otp:'.$staff->id.':'.$customer->id;
    }
}
