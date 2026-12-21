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
            'title' => __('New consultation from ').$this->consultation->name,
            'body' => $this->consultation->serviceLabel(),
            'url' => route('dashboard.consultations.show', $this->consultation),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->consultation;

        $mail = Mail::make()
            ->subject(__('New consultation #:id: :service', ['id' => $c->id, 'service' => $c->serviceLabel()]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__(':name asked for :service.', ['name' => Mail::text($c->name), 'service' => Mail::text(mb_strtolower($c->serviceLabel()))]))
            ->line(__('Reply within one working day.'));

        foreach (array_filter([__('Professional') => $c->expertLabel(), __('Preferred time') => $c->preferredTime(), __('Meeting') => $c->meeting()]) as $label => $value) {
            $mail->line("{$label}: ".Mail::text($value));
        }

        return $mail->action(__('Open the consultation'), route('dashboard.consultations.show', $c));
    }
}
