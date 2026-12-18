<?php

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** FR-77: a followed seller listed a new offer, or a saved offer got cheaper or came back. */
class OfferAlert extends Notification
{
    public function __construct(public Listing $listing, public string $event) {}

    public function via(object $notifiable): array
    {
        return setting('notifications.offer_alerts') ? ['database', 'mail'] : ['database'];
    }

    private function headline(): string
    {
        return match ($this->event) {
            'new' => 'New offer from '.($this->listing->owner?->name ?? 'a seller you follow'),
            'cheaper' => 'Price down on a saved offer',
            default => 'A saved offer is taking orders again',
        };
    }

    public function toArray(object $notifiable): array
    {
        return ['icon' => 'bookmark', 'title' => $this->headline(), 'body' => $this->listing->title.' · '.$this->listing->priceLabel(), 'url' => route('marketplace.show', $this->listing->slug)];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return Mail::make()->subject($this->headline())->greeting('Hello '.Mail::text($notifiable->name).',')
            ->line(Mail::text($this->listing->title).': '.$this->listing->priceLabel().'.')
            ->action('Open the offer', route('marketplace.show', $this->listing->slug))
            ->line('You get these because you saved the offer or follow the seller. Change it on the offer page or in Dashboard → Saved.');
    }
}
