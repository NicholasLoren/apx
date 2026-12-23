<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The order chat guide covers attachments, voice notes and how often the chat refreshes. */
return new class extends Migration
{
    private const SHIPPED = 'Each order has a chat between buyer and seller. Messages, files and every step of the order are kept for the record and cannot be edited or deleted.';

    private const UPDATED = 'Each order has a chat between buyer and seller. Messages, files, voice notes and every step of the order are kept for the record and cannot be edited or deleted.

- **Attach** photos or PDFs, such as lab reports, up to {uploads.document_mb} MB each.
- **Voice note**: when it is turned on, record a message of up to {exchange.voice_max_seconds} seconds. Your browser asks to use the microphone the first time. Listen to it before you send it, or remove it.
- New messages appear by themselves while the page is open, checked every {exchange.chat_refresh_seconds} seconds.';

    public function up(): void
    {
        $this->swap(self::SHIPPED, self::UPDATED);
    }

    public function down(): void
    {
        $this->swap(self::UPDATED, self::SHIPPED);
    }

    private function swap(string $find, string $put): void
    {
        $body = DB::table('pages')->where('slug', 'order-chat-and-safety')->value('body');
        if (is_string($body) && substr_count($body, $find) === 1 && ! str_contains($body, $put)) {
            DB::table('pages')->where('slug', 'order-chat-and-safety')->update(['body' => str_replace($find, $put, $body)]);
        }
    }
};
