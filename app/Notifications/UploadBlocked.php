<?php

namespace App\Notifications;

use App\Models\AuditLog;
use Illuminate\Notifications\Notification;

/** NFR-05: the virus scanner refused an upload. Dashboard only, to people who can read the audit log. */
class UploadBlocked extends Notification
{
    public function __construct(public AuditLog $log) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $who = $this->log->actor?->name ?? __('A visitor');

        return ['icon' => 'shield-alert', 'title' => __('Unsafe upload refused'),
            'body' => $who.__(' tried to upload a file that ClamAV flagged (').($this->log->meta['signature'] ?? 'unknown').__('). Nothing was kept.'),
            'url' => route('dashboard.audit', ['area' => ['upload']])];
    }
}
