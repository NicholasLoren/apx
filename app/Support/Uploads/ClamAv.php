<?php

namespace App\Support\Uploads;

use Closure;

/**
 * Scans with a running ClamAV daemon (clamd), streaming the file over its
 * socket with the INSTREAM command, so clamd needs no access to our disks.
 *
 *     UPLOAD_SCAN=clamav
 *     CLAMAV_SOCKET=unix:///var/run/clamav/clamd.ctl   (or tcp://127.0.0.1:3310)
 *
 * clamd's StreamMaxLength must be at least the largest upload allowed in
 * Settings → Uploads, or big files come back as failed and are refused.
 */
final class ClamAv implements VirusScanner
{
    /** @param  (Closure(): resource|false)|null  $connect  opens the socket; tests pass their own */
    public function __construct(
        private string $socket,
        private float $timeout = 30,
        private int $chunk = 8192,
        private ?Closure $connect = null,
    ) {}

    public function name(): string
    {
        return 'ClamAV';
    }

    public function scan(string $path): ScanResult
    {
        $file = @fopen($path, 'rb');
        if ($file === false) {
            return ScanResult::failed('The file could not be read.');
        }
        $conn = $this->open();
        if (! is_resource($conn)) {
            fclose($file);

            return ScanResult::failed('ClamAV is not reachable at '.$this->socket.'.');
        }

        try {
            // "z" commands end with a NUL byte; the stream is sent as length-prefixed chunks and a zero length.
            if (! $this->write($conn, "zINSTREAM\0")) {
                return ScanResult::failed('ClamAV closed the connection.');
            }
            while (! feof($file)) {
                $data = fread($file, $this->chunk);
                if ($data === false) {
                    return ScanResult::failed('The file could not be read.');
                }
                if ($data !== '' && ! $this->write($conn, pack('N', strlen($data)).$data)) {
                    return ScanResult::failed('ClamAV stopped reading the file (is StreamMaxLength big enough?).');
                }
            }
            $this->write($conn, pack('N', 0));

            return $this->parse($this->read($conn));
        } finally {
            fclose($file);
            fclose($conn);
        }
    }

    /** Whether clamd answers PING, for `php artisan uploads:check`. */
    public function ping(): bool
    {
        $conn = $this->open();
        if (! is_resource($conn)) {
            return false;
        }
        $this->write($conn, "zPING\0");
        $reply = $this->read($conn);
        fclose($conn);

        return $reply === 'PONG';
    }

    /** "stream: OK", "stream: Eicar-Test-Signature FOUND", or "… ERROR". */
    public function parse(?string $reply): ScanResult
    {
        if ($reply === null || $reply === '') {
            return ScanResult::failed('ClamAV gave no answer in time.');
        }
        $reply = preg_replace('/^stream:\s*/', '', $reply);
        if ($reply === 'OK') {
            return ScanResult::clean();
        }
        if (str_ends_with($reply, ' FOUND')) {
            return ScanResult::infected(trim(substr($reply, 0, -6)) ?: 'unknown');
        }

        return ScanResult::failed('ClamAV: '.$reply);
    }

    /** @return resource|false */
    private function open()
    {
        if ($this->connect) {
            return ($this->connect)();
        }
        $conn = @stream_socket_client($this->socket, $errno, $error, $this->timeout);
        if (is_resource($conn)) {
            stream_set_timeout($conn, (int) ceil($this->timeout));
        }

        return $conn;
    }

    /** @param  resource  $conn */
    private function write($conn, string $bytes): bool
    {
        while ($bytes !== '') {
            $sent = @fwrite($conn, $bytes);
            if ($sent === false || $sent === 0) {
                return false;
            }
            $bytes = substr($bytes, $sent);
        }

        return true;
    }

    /** Reads one NUL-terminated reply. @param  resource  $conn */
    private function read($conn): ?string
    {
        $reply = '';
        while (! feof($conn)) {
            $byte = fread($conn, 1);
            if ($byte === false || $byte === '') {
                if (stream_get_meta_data($conn)['timed_out'] ?? false) {
                    return null;
                }
                break;
            }
            if ($byte === "\0") {
                break;
            }
            $reply .= $byte;
        }

        return trim($reply);
    }
}
