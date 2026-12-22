<?php

namespace App\Notifications;

use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\Sms\TextMessages;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the client, whoever delivers, or the team that a service order moved on (FR-70, FR-71). */
class ServiceOrderUpdated extends Notification
{
    public function __construct(public ServiceOrder $order, public string $event, public ?User $actor = null, public bool $forTeam = false) {}

    public function via(object $notifiable): array
    {
        $quiet = $this->event === 'message' || $this->forTeam;
        $channels = $quiet || ! setting('notifications.service_order_updated') ? ['database'] : ['database', 'mail'];

        return $quiet ? $channels : [...$channels, ...TextMessages::via($notifiable, $this)]; // FR-130
    }

    private function headline(): string
    {
        $who = $this->actor?->name ?? __('Someone');

        return match ($this->event) {
            'submitted' => $this->forTeam ? __('New service order from :who', ['who' => $who]) : ($this->order->type === 'expert-hire' ? __(':who wants to hire you', ['who' => $who]) : __('New service order from :who', ['who' => $who])),
            'opened' => __('We opened an order for your consultation'),
            'assigned' => __('A service order was assigned to you'),
            'accepted' => __('Your order was accepted: work has started'),
            'delivered' => __('Work delivered: please review it'),
            'revision' => __(':who asked for changes', ['who' => $who]),
            'approved' => __(':who approved the work', ['who' => $who]),
            'closed' => __('Order closed'),
            'cancelled' => __('Order cancelled'),
            'disputed' => __(':who opened a dispute', ['who' => $who]),
            'settled' => __('The dispute was settled'),
            default => __('New message from :who', ['who' => $who]),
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
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->headline().' on '.$o->reference.', '.Mail::text($o->title).'.')
            ->line(__('Open the order to see the details and reply there, so everything stays on record.'))
            ->action(__('Open the order'), route('dashboard.service-orders.show', $o));
    }
}
