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
        // Always in the bell; by email unless Settings → Notifications turns it off.
        return setting('notifications.export_ready') ? ['database', 'mail'] : ['database'];
    }

    /** The bell and the Notifications page. */
    public function toArray(object $notifiable): array
    {
        $e = $this->export;

        return [
            'icon' => 'download',
            'title' => __('Your export is ready'),
            'body' => ucfirst(str_replace('-', ' ', $e->name)).', '.Format::number($e->rows).' rows, '.strtoupper($e->format),
            'url' => route('dashboard.exports'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->export;

        return Mail::make()->subject(__('Your export is ready: ').ucfirst(str_replace('-', ' ', $e->name)))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('Your export of ').str_replace('-', ' ', $e->name).' ('.Format::number($e->rows).' rows, '.strtoupper($e->format).__(') is ready.'))
            ->action(__('Download it'), route('dashboard.exports'))
            ->line(__('Sign in to download. The file is deleted on ').$e->expires_at->apxDate().'.');
    }
}
