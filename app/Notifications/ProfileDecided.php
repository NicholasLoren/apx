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
            ProfileStatus::Published => 'Your profile is live',
            ProfileStatus::Rejected => 'Changes needed to your profile',
            ProfileStatus::TakenDown => 'Your profile was taken down',
            default => 'Your profile is now '.$this->profile->status->label(),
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
        $mail = Mail::make()->subject($this->headline())->greeting("Hello {$notifiable->name},");

        return match ($p->status) {
            ProfileStatus::Published => $mail->line('Your profile "'.Mail::text($p->name).'" passed review and now shows in the '.config('app.name').' experts directory.')
                ->action('View your profile', route('experts.show', $p)),
            ProfileStatus::Rejected, ProfileStatus::TakenDown => $mail->line('Our team could not show "'.Mail::text($p->name).'". Their reason:')
                ->line(Mail::text($p->review_note))
                ->line('Change the profile and submit it again.')
                ->action('Edit your profile', route('dashboard.profile', ['kind' => $p->kind])),
            default => $mail->line('Your profile is now '.$p->status->label().'.'),
        };
    }
}
