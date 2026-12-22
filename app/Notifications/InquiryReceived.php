<?php

namespace App\Notifications;

use App\Models\Inquiry;
use App\Models\Profile;
use App\Support\Sms\TextMessages;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a lister, expert or company that someone enquired or wants to hire them (FR-44, FR-53). */
class InquiryReceived extends Notification
{
    public function __construct(public Inquiry $inquiry) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        // Always in the bell; by email unless Settings → Notifications turns it off.
        $key = $this->inquiry->subject instanceof Profile ? 'notifications.profile_inquiry' : 'notifications.inquiry_received';

        return [...(setting($key) ? ['database', 'mail'] : ['database']), ...TextMessages::via($notifiable, $this)];
    }

    private function headline(): string
    {
        return ($this->inquiry->isHire() ? __('New hire request from ') : __('New enquiry from ')).$this->inquiry->name;
    }

    /** The bell and the Notifications page (escaped when shown). */
    public function toArray(object $notifiable): array
    {
        return [
            'icon' => $this->inquiry->isHire() ? 'briefcase' : 'message-square',
            'title' => $this->headline(),
            'body' => $this->inquiry->subjectTitle(),
            'url' => $this->inquiry->dashboardUrl(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $i = $this->inquiry;
        $mail = Mail::make()
            ->subject(($i->isHire() ? __('Hire request: ') : __('New enquiry: ')).$i->subjectTitle())
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(Mail::text($i->name).($i->isHire() ? __(' would like to hire you') : __(' asked about "').Mail::text($i->subjectTitle()).'"').':')
            ->line(Mail::text($i->body))
            ->line(__('Reply to ').Mail::text($i->email).($i->phone ? __(' or call ').Mail::text($i->phone) : '').'.');

        return $i->dashboardUrl() ? $mail->action(__('See all enquiries'), $i->dashboardUrl()) : $mail;
    }
}
