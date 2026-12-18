<?php

namespace App\Models;

use App\Support\HomeContent;
use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Atlas commodity group (FR-20), e.g. metals or industrial minerals. */
#[Fillable(['slug', 'name', 'sort', 'hidden'])]
class MineralGroup extends Model
{
    protected static function booted(): void
    {
        $forget = function () {
            Lists::forget('mineral-groups');
            HomeContent::forgetAtlas();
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
        return ['hidden' => 'boolean', 'required_checks' => 'array'];
    }
}
