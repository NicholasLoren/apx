<?php

namespace App\Notifications;

use App\Models\Inquiry;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** Asks a guest to confirm their email before the enquiry reaches the seller, expert or company (FR-44, FR-53). */
class ConfirmInquiry extends Notification
{
    public function __construct(public Inquiry $inquiry) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute('inquiries.confirm', now()->addDays(2), ['inquiry' => $this->inquiry->id]);

        return Mail::make()
            ->subject(__('Confirm your enquiry: ').$this->inquiry->subjectTitle())
            ->greeting(__('Hello ').Mail::text($this->inquiry->name).',')
            ->line(__('Confirm your email address and we will send your ').($this->inquiry->isHire() ? 'request' : 'enquiry').' to '.$this->inquiry->recipientLabel().'.')
            ->action(__('Send my enquiry'), $url)
            ->line(__('The link works for 48 hours. If you did not write this enquiry, ignore this email and nothing is sent.'));
    }
}
