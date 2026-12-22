<?php

namespace App\Support\Sms;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Africa's Talking SMS API (FR-130), with the account from Settings → Text messages.
 * The username "sandbox" uses their simulator, which sends nothing real.
 *
 * https://developers.africastalking.com/docs/sms/sending
 */
class AfricasTalking
{
    /** Status codes that mean the message was accepted: processed, sent, queued. */
    private const ACCEPTED = [100, 101, 102];

    public function configured(): bool
    {
        return filled(setting('sms.username')) && filled(setting('sms.api_key'));
    }

    /**
     * Send one message. Returns ['ok' => bool, 'id' => ?string, 'cost' => ?string, 'error' => ?string];
     * never throws for an answer from Africa's Talking, only for a broken connection.
     *
     * @throws ConnectionException
     */
    public function send(string $to, string $message): array
    {
        if (! $this->configured()) {
            return ['ok' => false, 'id' => null, 'cost' => null, 'error' => __('Text messages are not set up: add the username and API key in Settings → Text messages.')];
        }
        $response = $this->http()->asForm()->post('/version1/messaging', array_filter([
            'username' => setting('sms.username'),
            'to' => $to,
            'message' => $message,
            'from' => setting('sms.sender_id') ?: null,
        ]));
        if (! $response->successful()) {
            return ['ok' => false, 'id' => null, 'cost' => null, 'error' => $this->problem($response->status(), $response->body())];
        }
        $recipient = $response->json('SMSMessageData.Recipients.0');
        if (! $recipient) {
            // No recipient: Africa's Talking explains why in Message ("InvalidSenderId" …).
            return ['ok' => false, 'id' => null, 'cost' => null, 'error' => (string) ($response->json('SMSMessageData.Message') ?: __('Africa\'s Talking did not accept the message.'))];
        }
        $ok = in_array((int) ($recipient['statusCode'] ?? 0), self::ACCEPTED, true);

        return [
            'ok' => $ok,
            'id' => $recipient['messageId'] ?? null,
            'cost' => $recipient['cost'] ?? null,
            'error' => $ok ? null : (string) ($recipient['status'] ?? __('Not sent')),
        ];
    }

    /** The account balance ("UGX 1,250.00"), or null if it cannot be read. */
    public function balance(): ?string
    {
        if (! $this->configured()) {
            return null;
        }
        try {
            $response = $this->http()->get('/version1/user', ['username' => setting('sms.username')]);
        } catch (ConnectionException) {
            return null;
        }

        return $response->successful() ? $response->json('UserData.balance') : null;
    }

    private function http(): PendingRequest
    {
        $base = setting('sms.username') === 'sandbox' ? 'https://api.sandbox.africastalking.com' : 'https://api.africastalking.com';

        return Http::baseUrl($base)->acceptJson()->timeout(15)->connectTimeout(5)
            ->withHeaders(['apiKey' => (string) setting('sms.api_key')]);
    }

    private function problem(int $status, string $body): string
    {
        $text = trim(strip_tags($body));

        return match (true) {
            $status === 401 => __('Africa\'s Talking refused the username or API key.'),
            $text !== '' && strlen($text) < 200 => $text,
            default => __('Africa\'s Talking answered with an error (HTTP :status).', ['status' => $status]),
        };
    }
}
