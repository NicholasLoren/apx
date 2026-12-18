<?php

namespace App\Notifications;

use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the client, whoever delivers, or the team that a service order moved on (FR-70, FR-71). */
class ServiceOrderUpdated extends Notification
{
    public function __construct(public ServiceOrder $order, public string $event, public ?User $actor = null, public bool $forTeam = false) {}

    public function via(object $notifiable): array
    {
        return $this->event === 'message' || $this->forTeam || ! setting('notifications.service_order_updated') ? ['database'] : ['database', 'mail'];
    }

    private function headline(): string
    {
        $who = $this->actor?->name ?? 'Someone';

        return match ($this->event) {
            'submitted' => $this->forTeam ? "New service order from {$who}" : ($this->order->type === 'expert-hire' ? "{$who} wants to hire you" : "New service order from {$who}"),
            'opened' => 'We opened an order for your consultation',
            'assigned' => 'A service order was assigned to you',
            'accepted' => 'Your order was accepted: work has started',
            'delivered' => 'Work delivered: please review it',
            'revision' => "{$who} asked for changes",
            'approved' => "{$who} approved the work",
            'closed' => 'Order closed',
            'cancelled' => 'Order cancelled',
            'disputed' => "{$who} opened a dispute",
            'settled' => 'The dispute was settled',
            default => "New message from {$who}",
        };
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icon' => match ($this->event) {
                'submitted', 'opened', 'assigned' => 'briefcase', 'accepted', 'approved', 'closed' => 'circle-check', 'cancelled' => 'circle-x', 'disputed', 'settled' => 'scale',
                'delivered' => 'package-check', 'revision' => 'rotate-ccw', default => 'message-square',
            },
            'title' => $this->headline(),
            'body' => $this->order->reference.' · '.$this->order->title,
            'url' => route('dashboard.service-orders.show', $this->order),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;

        return Mail::make()->subject($this->headline().": {$o->reference}")
            ->greeting("Hello {$notifiable->name},")
            ->line($this->headline().' on '.$o->reference.', '.Mail::text($o->title).'.')
            ->line('Open the order to see the details and reply there, so everything stays on record.')
            ->action('Open the order', route('dashboard.service-orders.show', $o));
    }
}
