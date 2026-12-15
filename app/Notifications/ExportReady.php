<?php

namespace App\Notifications;

use App\Models\Export;
use App\Support\Format;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A background export is ready to download (T-15). The link needs the person to be signed in. */
class ExportReady extends Notification
{
    public function __construct(public Export $export) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return setting('notifications.export_ready') ? ['mail'] : []; // Settings → Notifications
    }

    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->export;

        return Mail::make()->subject('Your export is ready: '.ucfirst(str_replace('-', ' ', $e->name)))
            ->greeting("Hello {$notifiable->name},")
            ->line('Your export of '.str_replace('-', ' ', $e->name).' ('.Format::number($e->rows).' rows, '.strtoupper($e->format).') is ready.')
            ->action('Download it', route('dashboard.exports'))
            ->line('Sign in to download. The file is deleted on '.$e->expires_at->apxDate().'.');
    }
}
