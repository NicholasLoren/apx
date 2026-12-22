<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\User;
use App\Support\Sms\TextMessages;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a party (or the team) that an exchange order moved on (FR-73 to FR-75).
 * Chat messages and team alerts go to the bell only; steps also go by email
 * unless Settings → Notifications turns it off.
 */
class OrderUpdated extends Notification
{
    public function __construct(public Order $order, public string $event, public ?User $actor = null, public bool $forTeam = false) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $quiet = $this->event === 'message' || $this->event === 'reported';
        $channels = $quiet || ! setting('notifications.order_updated') ? ['database'] : ['database', 'mail'];

        // Steps also go by text to people who agreed (FR-130); chat stays in the bell and email.
        return $quiet || $this->forTeam ? $channels : [...$channels, ...TextMessages::via($notifiable, $this)];
    }

    private function headline(): string
    {
        $who = $this->actor?->name ?? __('The other side');

        return match ($this->event) {
            'placed' => __('New order from :who', ['who' => $who]),
            'proposed' => __(':who proposed new terms', ['who' => $who]),
            'agreed' => __('Terms agreed: next, payment'),
            'payment_details' => __('Payment details added'),
            'payment_details_changed' => __('Warning: payment details changed'),
            'paid' => __(':who recorded a payment', ['who' => $who]),
            'payment_confirmed' => __('Payment received by the seller'),
            'payment_not_received' => __('The seller has not received your payment'),
            'payment_due' => __('Payment due by ').$this->order->pay_by?->apxDate(),
            'payment_overdue' => __('The date to pay by has passed'),
            'cancelled' => __('Order cancelled'),
            'fulfilled' => __('Order handed over: please inspect'),
            'completed' => __('Order complete'),
            'disputed' => $this->forTeam ? __('Order disputed: needs the team') : __('Order disputed'),
            'resolved' => __('Dispute settled'),
            'reported' => __('A message was reported'),
            default => __('New message from :who', ['who' => $who]),
        };
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icon' => match ($this->event) {
                'placed' => 'shopping-cart', 'agreed', 'completed', 'payment_confirmed' => 'circle-check', 'cancelled' => 'circle-x',
                'disputed', 'reported', 'payment_details_changed', 'payment_not_received', 'payment_overdue' => 'triangle-alert', 'fulfilled' => 'truck',
                'payment_details', 'paid', 'payment_due' => 'landmark', default => 'message-square',
            },
            'title' => $this->headline(),
            'body' => $this->order->reference.' · '.$this->order->title,
            'url' => route('dashboard.orders.show', $this->order),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;

        return Mail::make()->subject($this->headline().": {$o->reference}")
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->headline().__(' on order ').$o->reference.', '.Mail::text($o->title).'.')
            ->line($this->event === 'payment_details_changed'
                ? __('If you have not paid yet, confirm the new details with the seller by a phone number you already know before you pay. Changed bank details are the most common way payments are stolen.')
                : __('Open the order to see the details and reply. Keep the conversation in the order chat, so it stays on record if anything goes wrong.'))
            ->action(__('Open the order'), route('dashboard.orders.show', $o));
    }
}
