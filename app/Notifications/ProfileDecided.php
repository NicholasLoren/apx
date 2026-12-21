<?php

namespace App\Notifications;

use App\Enums\ProfileStatus;
use App\Models\Profile;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a professional or company what the review decided (FR-50). */
class ProfileDecided extends Notification
{
    public function __construct(public Profile $profile) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return setting('notifications.profile_decided') ? ['database', 'mail'] : ['database'];
    }

    private function headline(): string
    {
        return match ($this->profile->status) {
            ProfileStatus::Published => __('Your profile is live'),
            ProfileStatus::Rejected => __('Changes needed to your profile'),
            ProfileStatus::TakenDown => __('Your profile was taken down'),
            default => __('Your profile is now ').$this->profile->status->label(),
        };
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icon' => match ($this->profile->status) {
                ProfileStatus::Published => 'circle-check', ProfileStatus::Rejected => 'pencil', default => 'circle-alert'
            },
            'title' => $this->headline(),
            'body' => $this->profile->name,
            'url' => route('dashboard.profile', ['kind' => $this->profile->kind]),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->profile;
        $mail = Mail::make()->subject($this->headline())->greeting(__('Hello :name,', ['name' => $notifiable->name]));

        return match ($p->status) {
            ProfileStatus::Published => $mail->line(__('Your profile "').Mail::text($p->name).__('" passed review and now shows in the ').config('app.name').__(' experts directory.'))
                ->action(__('View your profile'), route('experts.show', $p)),
            ProfileStatus::Rejected, ProfileStatus::TakenDown => $mail->line(__('Our team could not show "').Mail::text($p->name).__('". Their reason:'))
                ->line(Mail::text($p->review_note))
                ->line(__('Change the profile and submit it again.'))
                ->action(__('Edit your profile'), route('dashboard.profile', ['kind' => $p->kind])),
            default => $mail->line(__('Your profile is now ').$p->status->label().'.'),
        };
    }
}
