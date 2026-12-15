<?php

namespace App\Notifications;

use App\Models\Inquiry;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a lister someone enquired about their listing (FR-44). */
class InquiryReceived extends Notification
{
    public function __construct(public Inquiry $inquiry) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return setting('notifications.inquiry_received') ? ['mail'] : []; // Settings → Notifications
    }

    public function toMail(object $notifiable): MailMessage
    {
        $i = $this->inquiry;

        return Mail::make()
            ->subject("New enquiry: {$i->subject->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line(Mail::text($i->name).' asked about "'.Mail::text($i->subject->title).'":')
            ->line(Mail::text($i->body))
            ->line('Reply to '.Mail::text($i->email).($i->phone ? ' or call '.Mail::text($i->phone) : '').'.')
            ->action('See all enquiries', route('dashboard.listings.show', ['listing' => $i->subject, 'tab' => 'enquiries']));
    }
}
