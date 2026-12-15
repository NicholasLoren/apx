<?php

namespace App\Notifications;

use App\Enums\ListingStatus;
use App\Models\Listing;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the owner what moderation decided (FR-43). */
class ListingDecided extends Notification
{
    public function __construct(public Listing $listing) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        // Always in the bell; by email unless Settings → Notifications turns it off.
        return setting('notifications.listing_decided') ? ['database', 'mail'] : ['database'];
    }

    /** The bell and the Notifications page (escaped when shown). */
    public function toArray(object $notifiable): array
    {
        $l = $this->listing;

        return [
            'icon' => match ($l->status) {
                ListingStatus::Approved => 'circle-check', ListingStatus::Rejected => 'pencil', default => 'circle-alert'
            },
            'title' => match ($l->status) {
                ListingStatus::Approved => 'Your listing is live',
                ListingStatus::Rejected => 'Changes needed to your listing',
                ListingStatus::TakenDown => 'Your listing was taken down',
                default => 'Your listing is now '.$l->status->label(),
            },
            'body' => $l->title,
            'url' => route('dashboard.listings.show', $l),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->listing;
        $mail = Mail::make()->greeting("Hello {$notifiable->name},");

        return match ($l->status) {
            ListingStatus::Approved => $mail->subject("Your listing is live: {$l->title}")
                ->line("\"{$l->title}\" passed moderation and is now public on the ".config('app.name').' marketplace.')
                ->action('View the listing', route('marketplace.show', $l->slug)),
            ListingStatus::Rejected => $mail->subject("Changes needed: {$l->title}")
                ->line("Our moderators could not publish \"{$l->title}\" yet. Their reason:")
                ->line($l->rejection_reason)
                ->line('Edit the listing and submit it again.')
                ->action('Edit the listing', route('dashboard.listings.edit', $l)),
            ListingStatus::TakenDown => $mail->subject("Listing taken down: {$l->title}")
                ->line("\"{$l->title}\" was removed from the marketplace. The reason:")
                ->line($l->rejection_reason)
                ->line('Reply to this email if you think this is a mistake.'),
            default => $mail->subject("Update on {$l->title}")->line("Your listing is now {$l->status->label()}."),
        };
    }
}
