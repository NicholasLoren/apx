<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Atlas commodity group (FR-20), e.g. metals or industrial minerals. */
#[Fillable(['slug', 'name', 'sort'])]
class MineralGroup extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
