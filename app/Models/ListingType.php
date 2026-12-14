<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Marketplace listing type (FR-40): mine, ore, tailings, equipment, claim or property. */
#[Fillable(['slug', 'name', 'sort'])]
class ListingType extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
