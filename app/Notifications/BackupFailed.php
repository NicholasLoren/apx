<?php

namespace App\Notifications;

use App\Models\Backup;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** NFR-07: a backup failed, or its off-site copy did. To people who look after backups, in the bell and by email. */
class BackupFailed extends Notification
{
    public function __construct(public Backup $backup) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return ['icon' => 'database-backup', 'title' => $this->title(), 'body' => (string) $this->backup->error, 'url' => route('dashboard.backups')];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return Mail::make()->error()->subject($this->title())
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->title().'. '.__('The reason given:'))
            ->line(Mail::text((string) $this->backup->error))
            ->action(__('Open Backups'), route('dashboard.backups'))
            ->line(__('Until this is fixed, the site has no new backup.'));
    }

    private function title(): string
    {
        return $this->backup->status === 'failed' ? __('A backup failed') : __('A backup\'s off-site copy failed');
    }
}
