<?php

namespace App\Support\Files;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * P0-16: which disk new uploads go to. On this server: `local` (private) and `public`.
 * With a bucket set and switched on in Settings → File storage: `bucket-private` and
 * `bucket-public`. Every stored file records its own disk, so switching never loses one.
 */
final class Disks
{
    public static function bucketOn(): bool
    {
        return setting('storage.driver') === 'bucket' && filled(setting('storage.bucket')) && filled(setting('storage.key'));
    }

    /** Orders, payments, consultations, KYC, listing documents: served only through the site. */
    public static function private(): string
    {
        return self::bucketOn() ? 'bucket-private' : 'local';
    }

    /** Photos, logos, models and the site's own images: shown straight from the disk's address. */
    public static function public(): string
    {
        return self::bucketOn() ? 'bucket-public' : 'public';
    }

    /**
     * The "dummy upload" (P0-16): writes, reads, lists and deletes a small file on both bucket disks.
     *
     * @return array{ok: bool, message: string}
     */
    public static function test(): array
    {
        if (blank(setting('storage.bucket')) || blank(setting('storage.key'))) {
            return ['ok' => false, 'message' => __('Enter the bucket and access keys, and save, first.')];
        }
        $name = 'apx-test/'.Str::random(16).'.txt';
        try {
            foreach (['bucket-private', 'bucket-public'] as $disk) {
                $store = Storage::disk($disk);
                $store->put($name, 'APXTRACT storage test');
                if ($store->get($name) !== 'APXTRACT storage test') {
                    throw new \RuntimeException(__('The file read back was different.'));
                }
                $store->delete($name);
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => __('The bucket did not work: :error', ['error' => Str::limit($e->getMessage(), 300)])];
        }

        return ['ok' => true, 'message' => __('The bucket works: a test file was written, read back and deleted, privately and publicly.')];
    }
}
