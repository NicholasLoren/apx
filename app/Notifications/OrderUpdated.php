<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\User;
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
        return $this->event === 'message' || $this->event === 'reported' || ! setting('notifications.order_updated') ? ['database'] : ['database', 'mail'];
    }

    private function headline(): string
    {
        $who = $this->actor?->name ?? 'The other side';

        return match ($this->event) {
            'placed' => "New order from {$who}",
            'proposed' => "{$who} proposed new terms",
            'agreed' => 'Terms agreed: next, payment',
            'payment_details' => 'Payment details added',
            'payment_details_changed' => 'Warning: payment details changed',
            'paid' => "{$who} recorded a payment",
            'payment_confirmed' => 'Payment received by the seller',
            'payment_not_received' => 'The seller has not received your payment',
            'payment_due' => 'Payment due by '.$this->order->pay_by?->apxDate(),
            'payment_overdue' => 'The date to pay by has passed',
            'cancelled' => 'Order cancelled',
            'fulfilled' => 'Order handed over: please inspect',
            'completed' => 'Order complete',
            'disputed' => $this->forTeam ? 'Order disputed: needs the team' : 'Order disputed',
            'resolved' => 'Dispute settled',
            'reported' => 'A message was reported',
            default => "New message from {$who}",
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
            ->greeting("Hello {$notifiable->name},")
            ->line($this->headline().' on order '.$o->reference.', '.Mail::text($o->title).'.')
            ->line($this->event === 'payment_details_changed'
                ? 'If you have not paid yet, confirm the new details with the seller by a phone number you already know before you pay. Changed bank details are the most common way payments are stolen.'
                : 'Open the order to see the details and reply. Keep the conversation in the order chat, so it stays on record if anything goes wrong.')
            ->action('Open the order', route('dashboard.orders.show', $o));
    }
}
