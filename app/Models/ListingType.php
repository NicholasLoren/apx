<?php

namespace App\Models;

use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Marketplace listing type (FR-40): mine, ore, tailings, equipment, claim or property. */
#[Fillable(['slug', 'name', 'sort', 'hidden'])]
class ListingType extends Model
{
    protected static function booted(): void
    {
        $forget = function () {
            Lists::forget('listing-types');
        };
        static::saved($forget);
        static::deleted($forget);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return ['hidden' => 'boolean', 'required_checks' => 'array', 'required_documents' => 'array'];
    }
}
