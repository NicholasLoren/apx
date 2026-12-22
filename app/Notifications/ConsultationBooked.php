<?php

namespace App\Notifications;

use App\Models\Consultation;
use App\Models\User;
use App\Support\Format;
use App\Support\Sms\TextMessages;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the client their consultation is booked, or that the time moved (FR-61). */
class ConsultationBooked extends Notification
{
    public function __construct(public Consultation $consultation, public bool $moved = false) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $mail = setting('notifications.consultation_booked') ? ['mail'] : [];

        // Guests (an email route, no account) only get the email.
        return $notifiable instanceof User ? ['database', ...$mail, ...TextMessages::via($notifiable, $this)] : $mail;
    }

    private function when(): string
    {
        return Format::dateTime($this->consultation->booked_for).' '.Format::zone($this->consultation->booked_for).' ('.Format::city().' time)';
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icon' => 'calendar',
            'title' => ($this->moved ? __('Consultation moved to ') : __('Consultation booked for ')).$this->when(),
            'body' => $this->consultation->serviceLabel(),
            'url' => route('dashboard.consultations.show', $this->consultation),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->consultation;
        $mail = Mail::make()
            ->subject($this->moved ? __('Your consultation has a new time') : __('Your consultation is booked'))
            ->greeting(__('Hello ').Mail::text($c->name).',')
            ->line(__('Your ').Mail::text(mb_strtolower($c->serviceLabel())).__(' consultation is ').($this->moved ? 'now' : 'booked').' for '.$this->when().'.')
            ->line(__('If the time does not suit you, reply to this email.'));

        return $c->user_id ? $mail->action(__('See your consultation'), route('dashboard.consultations.show', $c)) : $mail;
    }
}
