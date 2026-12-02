<?php

namespace App\Services\Promotions;

use App\Enums\AdminStatus;
use App\Models\Admin;
use App\Models\Marketer;
use App\Models\Vendor;
use App\Notifications\PromotionNotification;
use Illuminate\Support\Facades\Log;

/** Sends PromotionNotification to a vendor team, a marketer team or the admins holding a permission. */
class PromotionNotifier
{
    public function vendor(?string $vendorId, string $key, array $params, string $url, array $extra = []): void
    {
        $vendor = $vendorId ? Vendor::find($vendorId) : null;
        foreach ($vendor?->vendorAdmins()->where('is_active', true)->get() ?? [] as $recipient) {
            $this->send($recipient, $key, $params, $url, $extra);
        }
    }

    public function marketer(?string $marketerId, string $key, array $params, string $url, array $extra = []): void
    {
        $marketer = $marketerId ? Marketer::find($marketerId) : null;
        foreach ($marketer?->marketerAdmins()->get() ?? [] as $recipient) {
            if (($recipient->is_active ?? true) === false) {
                continue;
            }
            $this->send($recipient, $key, $params, $url, $extra);
        }
    }

    public function admins(string $permission, string $key, array $params, string $url, array $extra = []): void
    {
        Admin::where('status', AdminStatus::Active->value)->get()
            ->filter(fn (Admin $admin) => $admin->can($permission))
            ->each(fn (Admin $admin) => $this->send($admin, $key, $params, $url, $extra));
    }

    private function send(object $recipient, string $key, array $params, string $url, array $extra): void
    {
        try {
            $recipient->notify(PromotionNotification::for($recipient, $key, $params, $url, $extra));
        } catch (\Throwable $e) {
            Log::warning('Promotion notification failed', ['key' => $key, 'error' => $e->getMessage()]);
        }
    }
}
