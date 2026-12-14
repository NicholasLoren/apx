<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Uganda county (D-14). Belongs to a district. */
#[Fillable(['source_id', 'district_id', 'name'])]
class County extends Model
{
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function subCounties(): HasMany
    {
        return $this->hasMany(SubCounty::class);
    }
}
