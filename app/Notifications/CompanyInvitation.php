<?php

namespace App\Notifications;

use App\Models\Profile;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A company asks a professional to appear on its profile (FR-51). */
class CompanyInvitation extends Notification
{
    public function __construct(public Profile $company) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return setting('notifications.profile_decided') ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icon' => 'building-2',
            'title' => $this->company->name.__(' invited you to their team'),
            'body' => __('Accept to appear on their company profile.'),
            'url' => route('dashboard.profile', ['kind' => 'individual']),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return Mail::make()->subject($this->company->name.__(' invited you to their team'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(Mail::text($this->company->name).__(' would like to list you as one of their people on ').config('app.name').'.')
            ->line(__('You appear on their profile only if you accept. You can leave at any time.'))
            ->action(__('Answer the invitation'), route('dashboard.profile', ['kind' => 'individual']));
    }
}
