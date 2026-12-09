<?php

namespace App\Notifications\Vendor;

use App\Models\FbnRemovalRequest;
use App\Notifications\BaseDatabaseBroadcastNotification;
use App\Notifications\Channels\VendorPushChannel;
use App\Support\Money;

/** Vendor is told when an FBN removal (withdrawal) request is approved, rejected or completed. */
class FbnRemovalRequestUpdated extends BaseDatabaseBroadcastNotification
{
    public function __construct(private readonly FbnRemovalRequest $removalRequest) {}

    public function notificationType(): string
    {
        return 'fbn_removal_'.$this->removalRequest->status;
    }

    public function notificationData(object $notifiable): array
    {
        return $this->toArray($notifiable);
    }

    public function via(object $notifiable): array
    {
        return ['database', VendorPushChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        $request = $this->removalRequest;
        $replace = [
            'number' => $request->request_number,
            'reason' => (string) $request->rejection_reason,
            'fee' => Money::format($request->fee_amount).' '.$request->currency,
        ];

        return [
            'type' => $this->notificationType(),
            'title' => __('fbn_removal.notify.title_'.$request->status, $replace),
            'body' => __('fbn_removal.notify.body_'.$request->status, $replace),
            'action_url' => route('partner.fbn-removals.index'),
            'request_number' => $request->request_number,
        ];
    }

    public function toPush(object $notifiable): array
    {
        $data = $this->toArray($notifiable);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'data' => ['screen' => 'fbn_removal_requests', 'id' => $this->removalRequest->id, 'type' => class_basename(static::class)],
        ];
    }

    public function broadcastOn(): array
    {
        return [];
    }
}
