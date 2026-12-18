<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The weekly note in a project-management workspace (FR-91). One per week. */
class ServiceOrderNote extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['week_of' => 'date'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
