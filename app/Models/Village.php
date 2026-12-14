<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Uganda village or cell, the smallest unit (D-14). */
#[Fillable(['source_id', 'parish_id', 'name'])]
class Village extends Model
{
    public function parish(): BelongsTo
    {
        return $this->belongsTo(Parish::class);
    }
}
