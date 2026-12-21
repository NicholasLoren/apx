<?php

namespace App\Support\Backup;

use RuntimeException;

/**
 * Backup file format (NFR-07): gzip, then libsodium secretstream
 * (XChaCha20-Poly1305), so a file is read and written in chunks and never
 * held in memory. Every chunk is authenticated and the last one is tagged
 * final: a changed, reordered or cut-off file is refused, never restored.
 *
 *   "APXBAK1\n" · 24-byte stream header · ( 4-byte big-endian length · chunk )…
 */
class Cipher
{
    public const MAGIC = "APXBAK1\n";

    private const CHUNK = 1048576; // 1 MiB of input per read

    /** A new key, base64 encoded, for BACKUP_KEY. */
    public static function newKey(): string
    {
        return 'base64:'.base64_encode(sodium_crypto_secretstream_xchacha20poly1305_keygen());
    }

    /** The 32-byte key from a BACKUP_KEY value ("base64:…"). */
    public static function key(?string $value): string
    {
        $raw = is_string($value) && str_starts_with($value, 'base64:') ? base64_decode(substr($value, 7), true) : false;
        if ($raw === false || strlen($raw) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
            throw new RuntimeException(__('BACKUP_KEY is missing or not a valid key. Create one with php artisan apx:backup:key.'));
        }

        return $raw;
    }

    public static function encrypt(string $from, string $to, string $key): void
    {
        [$in, $out] = [self::open($from, 'rb'), self::open($to, 'wb')];
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
        fwrite($out, self::MAGIC.$header);
        $zip = deflate_init(ZLIB_ENCODING_GZIP, ['level' => 6]);

        while (true) {
            $plain = fread($in, self::CHUNK);
            $last = $plain === '' || $plain === false || feof($in);
            $packed = deflate_add($zip, (string) $plain, $last ? ZLIB_FINISH : ZLIB_NO_FLUSH);
            if ($packed !== '' || $last) {
                $tag = $last ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
                $sealed = sodium_crypto_secretstream_xchacha20poly1305_push($state, $packed, '', $tag);
                fwrite($out, pack('N', strlen($sealed)).$sealed);
            }
            if ($last) {
                break;
            }
        }
        fclose($in);
        if (! fclose($out)) {
            throw new RuntimeException(__('Could not write the backup file.'));
        }
    }

    public static function decrypt(string $from, string $to, string $key): void
    {
        [$in, $out] = [self::open($from, 'rb'), self::open($to, 'wb')];
        $bad = fn () => new RuntimeException(__('This backup file is damaged, incomplete or was made with another key.'));

        if (fread($in, strlen(self::MAGIC)) !== self::MAGIC) {
            throw new RuntimeException(__('This is not an APXTRACT backup file.'));
        }
        $header = fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
        if (strlen((string) $header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) {
            throw $bad();
        }
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
        $zip = inflate_init(ZLIB_ENCODING_GZIP);
        $final = false;

        while (! $final) {
            $length = fread($in, 4);
            if (strlen((string) $length) !== 4) {
                throw $bad(); // ended before the final chunk
            }
            $size = unpack('N', $length)[1];
            $sealed = $size > 0 ? self::readExactly($in, $size) : '';
            $opened = $sealed === null ? false : sodium_crypto_secretstream_xchacha20poly1305_pull($state, $sealed);
            if ($opened === false) {
                throw $bad();
            }
            [$packed, $tag] = $opened;
            $final = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
            $plain = inflate_add($zip, $packed, $final ? ZLIB_FINISH : ZLIB_SYNC_FLUSH);
            if ($plain === false) {
                throw $bad();
            }
            fwrite($out, $plain);
        }
        if (fread($in, 1) !== '') {
            throw $bad(); // data after the final chunk
        }
        fclose($in);
        fclose($out);
    }

    /** @return resource */
    private static function open(string $path, string $mode)
    {
        $handle = @fopen($path, $mode);
        if ($handle === false) {
            throw new RuntimeException(__('Could not open :path.', ['path' => $path]));
        }

        return $handle;
    }

    /** @param resource $in */
    private static function readExactly($in, int $size): ?string
    {
        $data = '';
        while (strlen($data) < $size && ! feof($in)) {
            $data .= fread($in, $size - strlen($data));
        }

        return strlen($data) === $size ? $data : null;
    }
}
