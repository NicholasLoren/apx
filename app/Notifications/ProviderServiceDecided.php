<?php

namespace App\Notifications;

use App\Models\ProviderService;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a provider whether their service was approved (FR-13). */
class ProviderServiceDecided extends Notification
{
    public function __construct(public ProviderService $service, public bool $approved) {}

    public function via(object $notifiable): array
    {
        return setting('notifications.profile_decided') ? ['database', 'mail'] : ['database'];
    }

    private function headline(): string
    {
        return $this->approved ? __('Your service is live') : __('Changes needed to your service');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icon' => $this->approved ? 'circle-check' : 'pencil',
            'title' => $this->headline(),
            'body' => $this->service->title,
            'url' => route('dashboard.profile', ['kind' => $this->service->profile->kind, 'tab' => 'services']),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = Mail::make()->subject($this->headline())->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->approved ? __('Your service ').Mail::text($this->service->title).__(' is now listed on your profile and its service page.') : __('Our team looked at ').Mail::text($this->service->title).__(' and needs changes before it can go live:'));
        if (! $this->approved) {
            $mail->line(Mail::text((string) $this->service->review_note));
        }

        return $mail->action(__('Open your services'), route('dashboard.profile', ['kind' => $this->service->profile->kind, 'tab' => 'services']));
    }
}
