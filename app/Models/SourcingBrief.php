<?php

namespace App\Models;

use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A client's sourcing brief and its shortlist (FR-101). Never public. */
class SourcingBrief extends Model
{
    #[Translatable]
    public const STATUSES = ['draft' => 'Draft', 'shared' => 'Shared with the client', 'closed' => 'Closed'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['shared_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (SourcingBrief $brief) {
            do {
                $ref = 'BRF-'.Str::upper(Str::of(Str::random(24))->replaceMatches('/[^A-HJ-NP-Z2-9]/i', '')->substr(0, 8));
            } while (strlen($ref) < 12 || static::where('reference', $ref)->exists());
            $brief->reference ??= $ref;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id')->withTrashed();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(SourcingCandidate::class);
    }
}
