<?php

namespace App\Support;

use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

/**
 * Every uploaded photo is stored as an optimised WebP: turned upright from its
 * camera orientation, scaled down and re-encoded as set in Settings → Uploads
 * (2,400 pixels and quality 82 unless changed). Re-encoding also drops EXIF and other metadata, so a photo never
 * carries the GPS position of a site or the owner's camera details.
 */
class WebpImage
{
    /** @return string path of a new .webp file (the caller adds it to the media library, which moves it) */
    public static function make(string $source, ?int $max = null, ?int $quality = null): string
    {
        $max ??= (int) setting('uploads.photo_max_side', 2400);
        $quality ??= (int) setting('uploads.photo_quality', 82);
        $target = tempnam(sys_get_temp_dir(), 'apx-img').'.webp';

        $image = Image::load($source)->orientation();
        if ($image->getWidth() > $max || $image->getHeight() > $max) {
            $image->fit(Fit::Max, $max, $max);
        }
        $image->format('webp')->quality($quality)->save($target);

        return $target;
    }
}
