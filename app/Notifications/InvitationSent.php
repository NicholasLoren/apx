<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The invitation email (D-08). Sent straight away, not queued, so the plain
 * token never sits in the queue store.
 */
class InvitationSent extends Notification
{
    public function __construct(public Invitation $invitation, public string $token) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inviter = $this->invitation->inviter?->name ?? 'The APXTRACT team';
        $role = $this->invitation->role->label();

        return (new MailMessage)
            ->subject("You're invited to join APXTRACT as {$role}")
            ->greeting($this->invitation->name ? "Hello {$this->invitation->name}," : 'Hello,')
            ->line("{$inviter} has invited you to join APXTRACT, Uganda's minerals platform, as {$role}.")
            ->line($this->invitation->role->describe())
            ->action('Accept the invitation', route('invitations.show', $this->token))
            ->line('The link works once and expires on '.$this->invitation->expires_at->format('j F Y').'.')
            ->line('If you were not expecting this, ignore this email. No account is created unless you accept.');
    }
}
