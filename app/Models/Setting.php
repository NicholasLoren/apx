<?php

namespace App\Models;

use App\Support\Files\Disks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One saved setting. Read them through App\Support\Settings\Settings (cached),
 * not this model. Picture settings keep their file as media on the row.
 */
class Setting extends Model implements HasMedia
{
    use InteractsWithMedia;

    /** @return static|null */
    public static function byKey(string $key): ?self
    {
        return static::where('key', $key)->first();
    }

    protected $fillable = ['key', 'value', 'updated_by'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('file')->singleFile()->useDisk(Disks::public())
            ->acceptsMimeTypes(['image/webp', 'image/png']);
    }

    /** Site icons in the sizes browsers and phones ask for. Made straight away: they are tiny. */
    public function registerMediaConversions(?Media $media = null): void
    {
        if (! $media?->getCustomProperty('icon')) {
            return; // only the site icon gets sizes
        }
        foreach ([32, 180, 192, 512] as $size) {
            $this->addMediaConversion('icon'.$size)->fit(Fit::Crop, $size, $size)->format('png')->nonQueued();
        }
    }
}
