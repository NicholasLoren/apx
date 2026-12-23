<?php

namespace App\Support\Files;

use Closure;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Fetch a photo from a link for the image editor (x-ui.image-upload, "From a link").
 * A browser cannot read another site's pixels, so the server downloads it, carefully:
 * http and https only, every address the name resolves to must be on the public
 * internet (never this server, the local network or cloud metadata), the connection
 * is pinned to the address that was checked, each redirect is checked the same way,
 * the size is capped while reading, and only real JPEG, PNG or WebP files come back.
 */
class RemoteImage
{
    public const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private const REDIRECTS = 3;

    /** Swapped in tests: host => list of IP addresses. */
    public static ?Closure $resolver = null;

    /**
     * @return array{bytes: string, type: string, name: string}
     *
     * @throws RuntimeException with a message for the person
     */
    public static function fetch(string $url, int $maxBytes): array
    {
        $url = trim($url);
        for ($hop = 0; $hop <= self::REDIRECTS; $hop++) {
            [$host, $port, $ip] = self::check($url);
            $tooBig = false;
            try {
                $response = Http::withOptions([
                    'allow_redirects' => false,
                    // Connect only to the address that was checked, so a second DNS answer cannot point elsewhere.
                    'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:".(str_contains($ip, ':') ? "[{$ip}]" : $ip)]],
                    // Stop reading as soon as it is bigger than allowed.
                    'progress' => function ($total, $now) use ($maxBytes, &$tooBig) {
                        if ($total > $maxBytes || $now > $maxBytes) {
                            $tooBig = true;
                            throw new RuntimeException('too big');
                        }
                    },
                ])->withHeaders(['Accept' => 'image/webp,image/png,image/jpeg;q=0.9', 'User-Agent' => 'APXTRACT image fetch'])
                    ->connectTimeout(5)->timeout(15)->get($url);
            } catch (Throwable $e) {
                if ($tooBig) {
                    throw self::tooBig($maxBytes);
                }
                if (! $e instanceof ConnectionException && ! $e instanceof TransferException) {
                    throw $e;
                }

                throw new RuntimeException(__('That site did not answer. Check the link, or download the photo and upload it.'));
            }
            if ($response->redirect()) {
                $next = (string) $response->header('Location');
                if ($next === '') {
                    break;
                }
                $url = (string) UriResolver::resolve(new Uri($url), new Uri($next));

                continue;
            }
            if (! $response->successful()) {
                throw new RuntimeException(__('That site refused to give the photo (error :code). Download it and upload it instead.', ['code' => $response->status()]));
            }
            if ((int) $response->header('Content-Length') > $maxBytes) {
                throw self::tooBig($maxBytes);
            }
            $bytes = $response->body();
            if (strlen($bytes) > $maxBytes) {
                throw self::tooBig($maxBytes);
            }
            $type = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '';
            if (! isset(self::TYPES[$type]) || @getimagesizefromstring($bytes) === false) {
                throw new RuntimeException(__('That link is not a JPEG, PNG or WebP photo. Open the photo itself and copy its address.'));
            }

            return ['bytes' => $bytes, 'type' => $type, 'name' => self::name($url, self::TYPES[$type])];
        }

        throw new RuntimeException(__('That link redirects too many times.'));
    }

    /** @return array{0: string, 1: int, 2: string} host, port and the checked address to connect to */
    public static function check(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(trim($parts['host'] ?? '', '[]'));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException(__('Paste a full web address that starts with https://'));
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        if (! in_array($port, [80, 443, 8080, 8443], true)) {
            throw new RuntimeException(__('That link uses a port photos are not fetched from.'));
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : self::resolve($host);
        if ($ips === []) {
            throw new RuntimeException(__('That site could not be found. Check the link.'));
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException(__('Photos can only come from public websites.'));
            }
        }

        return [$host, $port, $ips[0]];
    }

    /** @return list<string> */
    private static function resolve(string $host): array
    {
        if (self::$resolver) {
            return array_values((self::$resolver)($host));
        }
        $ips = [];
        foreach (@dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $r) {
            $ips[] = $r['ip'] ?? $r['ipv6'] ?? null;
        }

        return array_values(array_unique(array_filter($ips)));
    }

    private static function name(string $url, string $ext): string
    {
        $base = pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME);
        $base = preg_replace('/[^\w.-]+/u', '-', urldecode($base)) ?: 'photo';

        return mb_substr(trim($base, '-.') ?: 'photo', 0, 80).'.'.$ext;
    }

    private static function tooBig(int $maxBytes): RuntimeException
    {
        return new RuntimeException(__('That photo is bigger than :mb MB.', ['mb' => round($maxBytes / 1048576)]));
    }
}
