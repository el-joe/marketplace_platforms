<?php

namespace App\Notifications;

use App\Models\Admin;
use App\Models\MarketerAdmin;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * Promotions engine notifications (client notes M2-12, M2-17, M2-18): campaign proposal submitted / reviewed,
 * auto-enrolment skipped, campaign popup. One instance per recipient (Admin, VendorAdmin or MarketerAdmin);
 * the text comes from lang/{en,ar}/promotions.php "notifications.{key}.title|message".
 */
class PromotionNotification extends BaseDatabaseBroadcastNotification
{
    /**
     * @param  array<string, string|int|float>  $params
     */
    public function __construct(
        public readonly string $key,
        public readonly array $params,
        public readonly string $url,
        public readonly string $channel,
        public readonly array $extra = [],
    ) {}

    public static function for(object $notifiable, string $key, array $params, string $url, array $extra = []): self
    {
        $prefix = match (true) {
            $notifiable instanceof Admin => 'admin.',
            $notifiable instanceof MarketerAdmin => 'marketer.',
            default => 'vendor.',
        };

        return new self($key, $params, $url, $prefix.$notifiable->getKey(), $extra);
    }

    public function notificationType(): string
    {
        return 'promotion_'.$this->key;
    }

    public function notificationData(object $notifiable): array
    {
        $base = 'promotions.notifications.'.$this->key;

        return [
            'title' => __($base.'.title', $this->params),
            'message' => __($base.'.message', $this->params),
            'title_en' => __($base.'.title', $this->params, 'en'),
            'title_ar' => __($base.'.title', $this->params, 'ar'),
            'message_en' => __($base.'.message', $this->params, 'en'),
            'message_ar' => __($base.'.message', $this->params, 'ar'),
            'url' => $this->url,
            ...$this->extra,
        ];
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel($this->channel)];
    }
}
