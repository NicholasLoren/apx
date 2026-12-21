<?php

namespace App\Notifications;

use App\Models\SourcingBrief;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A shortlist was shared with the client, or the client answered it (FR-101). */
class SourcingBriefUpdated extends Notification
{
    public function __construct(public SourcingBrief $brief, public string $event, public ?User $actor = null) {}

    public function via(object $notifiable): array
    {
        return $this->event === 'shared' ? ['database', 'mail'] : ['database'];
    }

    private function headline(): string
    {
        return match ($this->event) {
            'shared' => __('Your shortlist is ready'),
            'updated' => __('Your shortlist was updated'),
            default => ($this->actor?->name ?? __('The client')).__(' answered the shortlist'),
        };
    }

    public function toArray(object $notifiable): array
    {
        return ['icon' => 'list-checks', 'title' => $this->headline(), 'body' => $this->brief->reference.' · '.$this->brief->title,
            'url' => route('dashboard.sourcing.show', $this->brief)];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return Mail::make()->subject($this->headline())->greeting(__('Hello ').Mail::text($notifiable->name).',')
            ->line(__('We have suggested people for "').Mail::text($this->brief->title).__('". Look through them, accept or turn down each, and hire the one you want.'))
            ->action(__('Open the shortlist'), route('dashboard.sourcing.show', $this->brief));
    }
}
