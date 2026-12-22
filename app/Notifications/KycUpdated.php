<?php

namespace App\Notifications;

use App\Models\KycCheck;
use App\Support\Sms\TextMessages;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a person how their identity check went (FR-112), or KYC officers that one waits. */
class KycUpdated extends Notification
{
    public function __construct(public KycCheck $check, public string $event, public bool $forTeam = false) {}

    public function via(object $notifiable): array
    {
        return $this->forTeam ? ['database'] : ['database', 'mail', ...TextMessages::via($notifiable, $this)];
    }

    private function headline(): string
    {
        return match ($this->event) {
            'submitted' => __('New identity check to review'),
            'verified' => __('Your identity is verified'),
            'rejected' => __('Your identity check was not accepted'),
            'more_info' => __('Your identity check needs more information'),
            'expiring' => __('Your identity document expires soon'),
            'expired' => __('Your identity document has expired'),
            default => __('Identity check updated'),
        };
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icon' => match ($this->event) {
                'verified' => 'badge-check', 'submitted' => 'id-card', default => 'triangle-alert'
            },
            'title' => $this->headline(),
            'body' => $this->forTeam ? $this->check->legal_name : ($this->check->reason ?? __('Open your identity check for details.')),
            'url' => $this->forTeam ? route('dashboard.kyc', ['check' => $this->check->id]) : route('dashboard.identity'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = Mail::make()->subject($this->headline())->greeting(__('Hello :name,', ['name' => $notifiable->name]));
        $mail = match ($this->event) {
            'verified' => $mail->line(__('Our team has verified your identity. You can now publish listings and profiles and take paid work.')),
            'expiring' => $mail->line(__('The identity document on your check expires on ').$this->check->id_expires_on?->apxDate().__('. Send a new check with a valid document before then to stay verified.')),
            'expired' => $mail->line(__('The identity document on your check has expired, so your account is no longer verified. Send a new check with a valid document.')),
            default => $mail->line(__('Our team looked at your identity check. What to do next:'))->line(Mail::text((string) $this->check->reason)),
        };

        return $mail->action(__('Open your identity check'), route('dashboard.identity'));
    }
}
