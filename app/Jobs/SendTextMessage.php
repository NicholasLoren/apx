<?php

namespace App\Jobs;

use App\Models\TextMessage;
use App\Support\Sms\TextMessages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Sends one logged text message (FR-130). A refusal is recorded, not retried; it would only be refused again. */
class SendTextMessage implements ShouldQueue
{
    use Queueable;

    public function __construct(public TextMessage $message) {}

    public function handle(TextMessages $texts): void
    {
        if ($this->message->status === 'queued') {
            $texts->deliver($this->message);
        }
    }
}
