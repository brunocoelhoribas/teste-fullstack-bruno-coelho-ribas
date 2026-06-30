<?php

declare(strict_types=1);


namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Jobs\SendWebhookToN8NJob;

class SendOrderStatusChangedWebhook
{
    public function handle(OrderStatusChanged $event): void
    {
        $payload = [
            'event' => 'order.status_changed',
            'order_id' => $event->order->id,
            'affiliate_id' => $event->order->affiliate_id,
            'previous_status' => $event->previousStatus->value,
            'new_status' => $event->newStatus->value,
            'total_value' => $event->order->total_value,
            'occurred_at' => now()->toIso8601String(),
        ];

        SendWebhookToN8NJob::dispatch($payload);
    }
}
