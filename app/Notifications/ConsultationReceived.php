<?php

namespace App\Notifications;

use App\Models\Consultation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the team a consultation request came in (FR-60, FR-61). */
class ConsultationReceived extends Notification
{
    public function __construct(public Consultation $consultation) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return setting('notifications.consultation_received') ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icon' => 'message-circle',
            'title' => 'New consultation from '.$this->consultation->name,
            'body' => $this->consultation->serviceLabel(),
            'url' => route('dashboard.consultations.show', $this->consultation),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->consultation;

        $mail = Mail::make()
            ->subject("New consultation #{$c->id}: {$c->serviceLabel()}")
            ->greeting("Hello {$notifiable->name},")
            ->line(Mail::text($c->name).' asked for '.Mail::text(mb_strtolower($c->serviceLabel())).'.')
            ->line('Reply within one working day.');

        foreach (array_filter(['Professional' => $c->expertLabel(), 'Preferred time' => $c->preferredTime(), 'Meeting' => $c->meeting()]) as $label => $value) {
            $mail->line("{$label}: ".Mail::text($value));
        }

        return $mail->action('Open the consultation', route('dashboard.consultations.show', $c));
    }
}
