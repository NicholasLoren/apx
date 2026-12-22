<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Support\Sms\TextMessages;
use Illuminate\Notifications\Notification;

/** Sends a notification as a text message through Africa's Talking (FR-130). */
class SmsChannel
{
    public function __construct(private TextMessages $texts) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $notifiable->textable()) {
            return;
        }
        $this->texts->queue($notifiable, $notifiable->phone, TextMessages::body($notification, $notifiable), TextMessages::kind($notification));
    }
}
