<?php

namespace App\Models;

use App\Support\Format;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/** FR-13: a service a professional or company offers; public once staff approve it. */
class ProviderService extends Model
{
    use SoftDeletes;

    #[Translatable]
    public const STATUSES = ['draft' => 'Draft', 'pending' => 'In review', 'published' => 'Live', 'rejected' => 'Changes needed'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price_minor' => 'integer', 'submitted_at' => 'datetime', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (ProviderService $s) {
            $base = Str::limit(Str::slug($s->title) ?: 'service', 120, '');
            $slug = $base;
            for ($i = 2; static::withTrashed()->where('profile_id', $s->profile_id)->where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $s->slug = $slug;
        });
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** Live only while its provider's profile is live too. */
    public function scopePublic(Builder $q): Builder
    {
        return $q->where('status', 'published')->whereHas('profile', fn ($q) => $q->published());
    }

    public function isPublic(): bool
    {
        return $this->status === 'published' && $this->profile?->isPublic();
    }

    public function priceLabel(): string
    {
        return $this->price_minor === null || ! $this->currency ? __('Quote') : Format::money($this->price_minor, $this->currency);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? ucfirst($this->status));
    }

    public function url(): string
    {
        return route('experts.service', [$this->profile, $this->slug]);
    }
}
