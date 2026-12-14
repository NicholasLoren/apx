<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A mineral or commodity (atlas, FR-20). Used for listing tags until the atlas moves to the database. */
#[Fillable(['slug', 'name', 'formula', 'mineral_group_id', 'sort'])]
class Mineral extends Model
{
    public function group(): BelongsTo
    {
        return $this->belongsTo(MineralGroup::class, 'mineral_group_id');
    }
}
