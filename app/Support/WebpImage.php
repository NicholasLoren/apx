<?php

namespace App\Support;

use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

/**
 * Every uploaded photo is stored as an optimised WebP: turned upright from its
 * camera orientation, no larger than MAX pixels on a side, re-encoded at
 * QUALITY. Re-encoding also drops EXIF and other metadata, so a photo never
 * carries the GPS position of a site or the owner's camera details.
 */
class WebpImage
{
    public const MAX = 2400;

    public const QUALITY = 82;

    /** @return string path of a new .webp file (the caller adds it to the media library, which moves it) */
    public static function make(string $source, int $max = self::MAX, int $quality = self::QUALITY): string
    {
        $target = tempnam(sys_get_temp_dir(), 'apx-img').'.webp';

        $image = Image::load($source)->orientation();
        if ($image->getWidth() > $max || $image->getHeight() > $max) {
            $image->fit(Fit::Max, $max, $max);
        }
        $image->format('webp')->quality($quality)->save($target);

        return $target;
    }
}
