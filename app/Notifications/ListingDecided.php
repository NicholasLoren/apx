<?php

namespace App\Notifications;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Support\Sms\TextMessages;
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
        return [...(setting('notifications.listing_decided') ? ['database', 'mail'] : ['database']), ...TextMessages::via($notifiable, $this)];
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
                ListingStatus::Approved => __('Your listing is live'),
                ListingStatus::Rejected => __('Changes needed to your listing'),
                ListingStatus::TakenDown => __('Your listing was taken down'),
                default => __('Your listing is now ').$l->status->label(),
            },
            'body' => $l->title,
            'url' => route('dashboard.listings.show', $l),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->listing;
        $mail = Mail::make()->greeting(__('Hello :name,', ['name' => $notifiable->name]));

        return match ($l->status) {
            ListingStatus::Approved => $mail->subject(__('Your listing is live: :title', ['title' => $l->title]))
                ->line(__('":title" passed moderation and is now public on the :app marketplace.', ['title' => $l->title, 'app' => config('app.name')]))
                ->action(__('View the listing'), route('marketplace.show', $l->slug)),
            ListingStatus::Rejected => $mail->subject(__('Changes needed: :title', ['title' => $l->title]))
                ->line(__('Our moderators could not publish ":title" yet. Their reason:', ['title' => $l->title]))
                ->line($l->rejection_reason)
                ->line(__('Edit the listing and submit it again.'))
                ->action(__('Edit the listing'), route('dashboard.listings.edit', $l)),
            ListingStatus::TakenDown => $mail->subject(__('Listing taken down: :title', ['title' => $l->title]))
                ->line(__('":title" was removed from the marketplace. The reason:', ['title' => $l->title]))
                ->line($l->rejection_reason)
                ->line(__('Reply to this email if you think this is a mistake.')),
            default => $mail->subject(__('Update on :title', ['title' => $l->title]))->line(__('Your listing is now :status.', ['status' => $l->status->label()])),
        };
    }
}
