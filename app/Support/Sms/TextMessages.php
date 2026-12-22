<?php

namespace App\Support\Sms;

use App\Jobs\SendTextMessage;
use App\Models\TextMessage;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Which updates go by text, to whom, and the log of what was sent (FR-130).
 * A notification adds the channel with `...TextMessages::via($notifiable, $this)`.
 */
class TextMessages
{
    /** Two SMS segments: longer messages cost more and may arrive split. */
    public const MAX = 306;

    public function __construct(private AfricasTalking $provider) {}

    /** @return list<string> the SMS channel when this person gets this update by text, else nothing */
    public static function via(object $notifiable, Notification $notification): array
    {
        return app(self::class)->wants($notifiable, self::kind($notification)) ? [SmsChannel::class] : [];
    }

    public static function kind(Notification $notification): string
    {
        return Str::snake(class_basename($notification));
    }

    public function wants(object $notifiable, string $kind): bool
    {
        return setting('sms.enabled') && in_array($kind, (array) setting('sms.messages', []), true)
            && $notifiable instanceof User && $notifiable->textable() && $this->provider->configured();
    }

    /** Log the message and hand it to the queue, so nobody waits for Africa's Talking. */
    public function queue(?User $user, string $to, string $body, string $kind): TextMessage
    {
        $message = TextMessage::create(['user_id' => $user?->id, 'to' => $to, 'body' => Str::limit($body, self::MAX, '…'), 'kind' => $kind]);
        SendTextMessage::dispatch($message);

        return $message;
    }

    /** Send a logged message now and record the answer. */
    public function deliver(TextMessage $message): TextMessage
    {
        try {
            $result = $this->provider->send($message->to, $message->body);
        } catch (ConnectionException $e) {
            $result = ['ok' => false, 'id' => null, 'cost' => null, 'error' => __('Could not reach Africa\'s Talking: :error', ['error' => Str::limit($e->getMessage(), 150)])];
        }
        $message->update([
            'status' => $result['ok'] ? 'sent' : 'failed',
            'provider_id' => $result['id'], 'cost' => $result['cost'],
            'error' => $result['ok'] ? null : Str::limit((string) $result['error'], 250),
            'sent_at' => $result['ok'] ? now() : null,
        ]);

        return $message;
    }

    /**
     * The text for a notification: its own toSms(), or "APXTRACT: <title>. <body> <link>" from what
     * the bell shows, shortened to two segments without cutting the link.
     */
    public static function body(Notification $notification, object $notifiable): string
    {
        if (method_exists($notification, 'toSms')) {
            return $notification->toSms($notifiable);
        }
        $data = $notification->toArray($notifiable);
        $head = config('app.name').': '.rtrim((string) ($data['title'] ?? ''), '.').'.';
        $link = isset($data['url']) ? ' '.$data['url'] : '';
        $room = self::MAX - mb_strlen($head) - mb_strlen($link) - 1;
        $body = filled($data['body'] ?? null) && $room > 10 ? ' '.Str::limit(strip_tags((string) $data['body']), $room - 1, '…') : '';

        return $head.$body.$link;
    }
}
