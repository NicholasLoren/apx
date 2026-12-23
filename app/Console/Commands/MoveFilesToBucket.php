<?php

namespace App\Console\Commands;

use App\Models\KycFile;
use App\Support\Auditor;
use App\Support\Files\Disks;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * P0-16: copies files stored on this server into the bucket set in Settings → File storage,
 * then points each record at the bucket and removes the server copy. Private files go to the
 * private bucket disk, public ones to the public disk. Safe to run again: moved files are skipped.
 */
class MoveFilesToBucket extends Command
{
    protected $signature = 'apx:storage:move {--dry-run : Count what would move, change nothing}';

    protected $description = 'Move uploaded files from this server into the storage bucket';

    public function handle(Auditor $auditor): int
    {
        if (! Disks::bucketOn()) {
            $this->error('Turn the bucket on in Settings → File storage, and test it, first.');

            return self::FAILURE;
        }
        $dry = (bool) $this->option('dry-run');
        $map = ['local' => 'bucket-private', 'public' => 'bucket-public'];
        $moved = 0;
        $failed = 0;

        Media::whereIn('disk', array_keys($map))->orderBy('id')->chunkById(100, function ($items) use ($map, $dry, &$moved, &$failed) {
            foreach ($items as $media) {
                $from = Storage::disk($media->disk);
                $to = Storage::disk($map[$media->disk]);
                $dir = dirname($media->getPathRelativeToRoot()); // the original, its conversions and responsive images
                try {
                    if (! $dry) {
                        foreach ($from->allFiles($dir) as $file) {
                            $to->writeStream($file, $from->readStream($file));
                        }
                        $old = $media->disk;
                        $media->forceFill(['disk' => $map[$old], 'conversions_disk' => $map[$media->conversions_disk ?: $old] ?? $map[$old]])->saveQuietly();
                        $from->deleteDirectory($dir);
                    }
                    $moved++;
                } catch (\Throwable $e) {
                    $failed++;
                    $this->warn("Media {$media->id}: {$e->getMessage()}");
                }
            }
        });

        KycFile::where('disk', 'local')->orderBy('id')->chunkById(100, function ($files) use ($dry, &$moved, &$failed) {
            foreach ($files as $file) {
                try {
                    if (! $dry) {
                        Storage::disk('bucket-private')->writeStream($file->path, Storage::disk('local')->readStream($file->path));
                        $file->forceFill(['disk' => 'bucket-private'])->saveQuietly();
                        Storage::disk('local')->delete($file->path);
                    }
                    $moved++;
                } catch (\Throwable $e) {
                    $failed++;
                    $this->warn("KYC file {$file->id}: {$e->getMessage()}");
                }
            }
        });

        $this->info(($dry ? 'Would move' : 'Moved')." $moved files".($failed ? ", $failed failed" : '').'.');
        if (! $dry) {
            $auditor->record('storage.moved', null, ['files' => $moved, 'failed' => $failed], system: true);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
