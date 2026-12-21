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
        $inviter = $this->invitation->inviter?->name ?? __('The ').config('app.name').' team';
        $role = $this->invitation->role->label();

        return Mail::make()
            ->subject(__('You\'re invited to join :app as :role', ['app' => config('app.name'), 'role' => $role]))
            ->greeting($this->invitation->name ? __('Hello :name,', ['name' => $this->invitation->name]) : __('Hello,'))
            ->line(__(':inviter has invited you to join :app, Uganda\'s minerals platform, as :role.', ['inviter' => $inviter, 'app' => config('app.name'), 'role' => $role]))
            ->line($this->invitation->role->describe())
            ->action(__('Accept the invitation'), route('invitations.show', $this->token))
            ->line(__('The link works once and expires on ').$this->invitation->expires_at->apxDate().'.')
            ->line(__('If you were not expecting this, ignore this email. No account is created unless you accept.'));
    }
}
