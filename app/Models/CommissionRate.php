<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A commission rate for one provider or one service category, overriding the default (FR-83). */
class CommissionRate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rate' => 'float'];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id')->withTrashed();
    }
}
