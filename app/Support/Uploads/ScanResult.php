<?php

namespace App\Support\Uploads;

/** What a virus scan found (NFR-05). */
final class ScanResult
{
    private function __construct(public readonly string $status, public readonly ?string $detail = null) {}

    public static function clean(): self
    {
        return new self('clean');
    }

    /** @param  string  $signature  the scanner's name for what it found, e.g. Eicar-Test-Signature */
    public static function infected(string $signature): self
    {
        return new self('infected', $signature);
    }

    /** The scanner could not give an answer (not running, timed out, file too big for it). */
    public static function failed(string $reason): self
    {
        return new self('failed', $reason);
    }

    public function isClean(): bool
    {
        return $this->status === 'clean';
    }

    public function isInfected(): bool
    {
        return $this->status === 'infected';
    }
}
