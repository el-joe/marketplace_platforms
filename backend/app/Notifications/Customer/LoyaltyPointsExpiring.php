<?php

namespace App\Notifications\Customer;

use App\Support\StorefrontUrl;
use Illuminate\Broadcasting\PrivateChannel;

/** M1-02: points expire soon (sent by loyalty:notify-expiring, once per expiry date). */
class LoyaltyPointsExpiring extends BaseCustomerNotification
{
    public function __construct(
        private readonly float $points,
        private readonly string $expiresOn,
        private readonly ?string $customerId = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function notificationType(): string
    {
        return 'loyalty_points_expiring';
    }

    public function notificationData(object $notifiable): array
    {
        $points = number_format($this->points);

        return [
            'title' => __('loyalty.notifications.expiring_title', [], 'en'),
            'title_ar' => __('loyalty.notifications.expiring_title', [], 'ar'),
            'message' => __('loyalty.notifications.expiring_body', ['points' => $points, 'date' => $this->expiresOn], 'en'),
            'message_ar' => __('loyalty.notifications.expiring_body', ['points' => $points, 'date' => $this->expiresOn], 'ar'),
            'url' => StorefrontUrl::to($notifiable->country ?? null, 'nawy-card', StorefrontUrl::languageOf($notifiable)),
            'points' => $this->points,
            'expires_on' => $this->expiresOn,
        ];
    }

    public function broadcastOn(): array
    {
        return $this->customerId === null ? [] : [new PrivateChannel('customer.'.$this->customerId)];
    }
}
