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
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $i = $this->inquiry;

        return (new MailMessage)
            ->subject("New enquiry: {$i->subject->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$i->name} asked about \"{$i->subject->title}\":")
            ->line($i->body)
            ->line("Reply to {$i->email}".($i->phone ? " or call {$i->phone}" : '').'.')
            ->action('See all enquiries', route('dashboard.listings.show', ['listing' => $i->subject, 'tab' => 'enquiries']));
    }
}
