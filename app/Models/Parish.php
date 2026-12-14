<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Uganda parish or ward (D-14). */
#[Fillable(['source_id', 'sub_county_id', 'name'])]
class Parish extends Model
{
    public function subCounty(): BelongsTo
    {
        return $this->belongsTo(SubCounty::class);
    }

    public function villages(): HasMany
    {
        return $this->hasMany(Village::class);
    }
}
