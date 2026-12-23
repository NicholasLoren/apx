<?php

namespace App\Models;

use App\Support\HomeContent;
use App\Support\Prices\PriceFeeds;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Where a mineral's price comes from automatically (FR-34). Set in Dashboard → Prices. */
class PriceFeed extends Model
{
    #[Translatable]
    public const SOURCES = [
        'worldbank' => 'World Bank monthly prices (free)',
        'metals_api' => 'Metals-API',
        'metalpriceapi' => 'MetalpriceAPI',
        'metals_dev' => 'Metals.dev',
    ];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(fn () => HomeContent::forgetAtlas());
        static::deleted(fn () => HomeContent::forgetAtlas());
    }

    protected function casts(): array
    {
        return ['factor' => 'float', 'active' => 'boolean', 'last_success_at' => 'datetime', 'last_error_at' => 'datetime', 'last_amount' => 'float', 'last_recorded_on' => 'date'];
    }

    public function mineral(): BelongsTo
    {
        return $this->belongsTo(Mineral::class);
    }

    public function sourceLabel(): string
    {
        return __(self::SOURCES[$this->source] ?? $this->source);
    }

    /** Hours after its day before a price from this feed is flagged out of date. */
    public function staleHours(): int
    {
        return $this->stale_hours ?? PriceFeeds::staleHoursFor($this->source);
    }
}
