<?php

namespace App\Support\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Pesapal API 3.0 (FR-80, D-35), with the account from Settings → Online payments.
 * Docs: https://developer.pesapal.com/how-to-integrate/e-commerce/api-30-json/api-reference
 *
 * Pesapal mostly answers HTTP 200 and puts the outcome in "status" ("200" or "500") and
 * "error" ({error_type, code, message}); every call here checks both.
 */
class Pesapal
{
    private const BASE = ['sandbox' => 'https://cybqa.pesapal.com/pesapalv3', 'live' => 'https://pay.pesapal.com/v3'];

    /** status_code in GetTransactionStatus. 0 is "invalid", which includes not paid yet. */
    public const STATUS = [0 => 'pending', 1 => 'completed', 2 => 'failed', 3 => 'reversed'];

    public function configured(): bool
    {
        return filled(setting('payments.consumer_key')) && filled(setting('payments.consumer_secret'));
    }

    public function environment(): string
    {
        return setting('payments.environment') === 'live' ? 'live' : 'sandbox';
    }

    /** Where Pesapal tells us a payment changed. Registered once per account and kept. */
    public function ipnUrl(): string
    {
        return route('payments.pesapal.ipn');
    }

    /**
     * Start a payment. Returns ['tracking_id' => …, 'redirect_url' => …].
     *
     * @param  array{reference: string, amount: float|int, currency: string, description: string, callback_url: string, cancellation_url?: string, email: string, phone?: ?string, first_name?: string, last_name?: string, country?: string}  $order
     */
    public function submit(array $order): array
    {
        $json = $this->post('/api/Transactions/SubmitOrderRequest', [
            'id' => $order['reference'],
            'currency' => $order['currency'],
            'amount' => $order['amount'],
            'description' => Str::limit($order['description'], 100, ''),
            'callback_url' => $order['callback_url'],
            'cancellation_url' => $order['cancellation_url'] ?? null,
            'notification_id' => $this->ipnId(),
            'redirect_mode' => 'TOP_WINDOW',
            'billing_address' => array_filter([
                'email_address' => $order['email'],
                'phone_number' => $order['phone'] ?? null,
                'first_name' => $order['first_name'] ?? null,
                'last_name' => $order['last_name'] ?? null,
                'country_code' => $order['country'] ?? null,
            ]),
        ]);
        if (blank($json['order_tracking_id'] ?? null) || blank($json['redirect_url'] ?? null)) {
            throw new PesapalException(__('Pesapal did not return a payment page.'));
        }

        return ['tracking_id' => $json['order_tracking_id'], 'redirect_url' => $json['redirect_url']];
    }

    /**
     * Where a payment stands. Returns status (pending, completed, failed, reversed), method,
     * account, confirmation_code, amount (major units, as Pesapal gives it), currency and description.
     */
    public function status(string $trackingId): array
    {
        $json = $this->get('/api/Transactions/GetTransactionStatus', ['orderTrackingId' => $trackingId], allowPending: true);
        // An unknown id also comes back as status_code 0, the code for "not paid yet": tell them apart.
        if (($json['error']['code'] ?? null) === 'invalid_order_tracking_id') {
            throw new PesapalException(__('Pesapal does not know this payment (:id).', ['id' => $trackingId]));
        }

        return [
            'status' => self::STATUS[(int) ($json['status_code'] ?? 0)] ?? 'pending',
            'method' => $json['payment_method'] ?? null,
            'account' => $json['payment_account'] ?? null,
            'confirmation_code' => $json['confirmation_code'] ?? null,
            'amount' => isset($json['amount']) ? (float) $json['amount'] : null,
            'currency' => $json['currency'] ?? null,
            'description' => $json['description'] ?? ($json['error']['message'] ?? null),
            'reference' => $json['merchant_reference'] ?? null,
        ];
    }

    /** Ask for money back. Pesapal accepts or refuses the request; the merchant account then approves it. */
    public function refund(string $confirmationCode, float|int $amount, string $by, string $remarks): void
    {
        $this->post('/api/Transactions/RefundRequest', ['confirmation_code' => $confirmationCode, 'amount' => $amount, 'username' => $by, 'remarks' => Str::limit($remarks, 250, '')]);
    }

    /** Check the keys and the notification address. Returns the IPN id. */
    public function check(): string
    {
        Cache::forget($this->cacheKey('token'));

        return $this->ipnId(fresh: true);
    }

    /** The id of our notification address at Pesapal: found in the account's list, or registered. */
    public function ipnId(bool $fresh = false): string
    {
        $key = $this->cacheKey('ipn:'.$this->ipnUrl());
        if (! $fresh && ($id = Cache::get($key))) {
            return $id;
        }
        $list = $this->get('/api/URLSetup/GetIpnList');
        $found = collect(array_is_list($list) ? $list : [])->first(fn ($row) => is_array($row) && ($row['url'] ?? null) === $this->ipnUrl() && filled($row['ipn_id'] ?? null));
        $id = $found['ipn_id'] ?? $this->post('/api/URLSetup/RegisterIPN', ['url' => $this->ipnUrl(), 'ipn_notification_type' => 'GET'])['ipn_id'] ?? null;
        if (blank($id)) {
            throw new PesapalException(__('Pesapal did not register our notification address.'));
        }
        Cache::forever($key, $id);

        return $id;
    }

    private function token(): string
    {
        $key = $this->cacheKey('token');
        if ($token = Cache::get($key)) {
            return $token;
        }
        $json = $this->check200($this->request(fn () => $this->http()->post('/api/Auth/RequestToken', [
            'consumer_key' => setting('payments.consumer_key'), 'consumer_secret' => setting('payments.consumer_secret'),
        ])));
        $token = $json['token'] ?? throw new PesapalException(__('Pesapal did not return a token.'));
        // Tokens last up to five minutes; keep it a little less than Pesapal says.
        $expires = isset($json['expiryDate']) ? rescue(fn () => now()->parse($json['expiryDate']), null, false) : null;
        Cache::put($key, $token, max(30, min(240, ($expires?->getTimestamp() ?? 0) - now()->getTimestamp() - 30)));

        return $token;
    }

    private function post(string $path, array $body): array
    {
        return $this->check200($this->request(fn () => $this->http()->withToken($this->token())->post($path, array_filter($body, fn ($v) => $v !== null))));
    }

    private function get(string $path, array $query = [], bool $allowPending = false): array
    {
        return $this->check200($this->request(fn () => $this->http()->withToken($this->token())->get($path, $query)), $allowPending);
    }

    private function request(callable $send): Response
    {
        if (! $this->configured()) {
            throw new PesapalException(__('Online payments are not set up: add the Pesapal keys in Settings → Online payments.'));
        }
        try {
            return $send();
        } catch (ConnectionException $e) {
            throw new PesapalException(__('Could not reach Pesapal: :error', ['error' => Str::limit($e->getMessage(), 150)]));
        }
    }

    /** Pesapal's answer, or its error as an exception. A payment not made yet is not an error. */
    private function check200(Response $response, bool $allowPending = false): array
    {
        $json = $response->json();
        if ($response->status() === 401) {
            throw new PesapalException(__('Pesapal refused the request: check the consumer key and secret.'));
        }
        if (! $response->successful() || ! is_array($json)) {
            throw new PesapalException(__('Pesapal answered with an error (HTTP :status).', ['status' => $response->status()]));
        }
        $error = $json['error'] ?? null;
        $failed = (is_array($error) && filled($error['code'] ?? $error['message'] ?? null)) || (string) ($json['status'] ?? '200') === '500';
        if ($failed && ! ($allowPending && isset($json['status_code']))) {
            $code = is_array($error) ? ($error['code'] ?? '') : '';
            throw new PesapalException(match ($code) {
                'invalid_consumer_key_or_secret_provided', 'invalid_api_credentials_provided' => __('Pesapal refused the consumer key and secret. Check them, and that the account (sandbox or live) matches the keys.'),
                default => Str::limit((string) (is_array($error) ? ($error['message'] ?? $code) : ($json['message'] ?? __('Pesapal refused the request.'))), 200),
            });
        }

        return $json;
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(self::BASE[$this->environment()])->acceptJson()->asJson()->timeout(20)->connectTimeout(5);
    }

    /** Cache keys change with the account, so switching keys or sandbox/live starts afresh. */
    private function cacheKey(string $what): string
    {
        return 'pesapal:'.$this->environment().':'.substr(hash('sha256', (string) setting('payments.consumer_key')), 0, 16).':'.$what;
    }
}
