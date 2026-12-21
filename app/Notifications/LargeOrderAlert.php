<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

/** FR-113: an exchange order above the alert amount in Settings → Exchange was agreed. Dashboard only. */
class LargeOrderAlert extends Notification
{
    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['icon' => 'triangle-alert', 'title' => __('Large order agreed: ').$this->order->money($this->order->total_minor),
            'body' => $this->order->reference.' · '.$this->order->title, 'url' => route('dashboard.orders.show', $this->order)];
    }
}
