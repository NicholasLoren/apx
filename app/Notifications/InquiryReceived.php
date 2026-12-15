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
        // Always in the bell; by email unless Settings → Notifications turns it off.
        return setting('notifications.inquiry_received') ? ['database', 'mail'] : ['database'];
    }

    /** The bell and the Notifications page (escaped when shown). */
    public function toArray(object $notifiable): array
    {
        return [
            'icon' => 'message-square',
            'title' => 'New enquiry from '.$this->inquiry->name,
            'body' => $this->inquiry->subject?->title,
            'url' => $this->inquiry->subject ? route('dashboard.listings.show', ['listing' => $this->inquiry->subject, 'tab' => 'enquiries']) : null,
        ];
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
