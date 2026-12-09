<?php

namespace App\Notifications;

use App\Enums\BrandRequestStatus;
use App\Models\BrandRequest;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * Tells a vendor team member that their brand request was approved or rejected
 * (with the admin's reason). Database + broadcast, like the product request notifications.
 */
class BrandRequestReviewed extends BaseDatabaseBroadcastNotification
{
    public function __construct(
        public readonly BrandRequest $brandRequest,
        public readonly string $broadcastChannel,
    ) {}

    public function notificationType(): string
    {
        return 'brand_request_'.$this->outcome();
    }

    public function notificationData(object $notifiable): array
    {
        $key = 'brand_requests.notifications.'.$this->outcome();
        $params = fn (string $locale): array => [
            'name' => $this->brandRequest->displayName($locale),
            'reason' => (string) $this->brandRequest->rejection_reason,
        ];

        return [
            'title' => __($key.'.title'),
            'message' => __($key.'.message', $params(app()->getLocale())),
            'title_en' => __($key.'.title', [], 'en'),
            'title_ar' => __($key.'.title', [], 'ar'),
            'message_en' => __($key.'.message', $params('en'), 'en'),
            'message_ar' => __($key.'.message', $params('ar'), 'ar'),
            'url' => route('partner.brand-requests.index'),
            'brand_request_id' => $this->brandRequest->id,
            'brand_id' => $this->brandRequest->brand_id,
            'rejection_reason' => $this->brandRequest->rejection_reason,
        ];
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel($this->broadcastChannel)];
    }

    private function outcome(): string
    {
        return $this->brandRequest->status === BrandRequestStatus::Approved ? 'approved' : 'rejected';
    }
}
