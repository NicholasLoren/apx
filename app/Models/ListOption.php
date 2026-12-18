<?php

namespace App\Models;

use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One value in a dropdown list kept in the database (Settings → Dropdown
 * lists): price units, consultation services, service categories, expert categories, reasons to send a listing back.
 * Records store the `slug`; `name` is what people see. Hidden values stay
 * valid on old records but leave the dropdowns.
 */
#[Fillable(['list', 'slug', 'name', 'sort', 'hidden'])]
class ListOption extends Model
{
    protected static function booted(): void
    {
        static::saved(fn (self $o) => Lists::forget($o->list));
        static::deleted(fn (self $o) => Lists::forget($o->list));
    }

    protected function casts(): array
    {
        return ['hidden' => 'boolean'];
    }
}
