<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** An enquiry about a listing or profile (FR-44, FR-53). Seen by the owner and staff. */
#[Fillable(['user_id', 'name', 'email', 'phone', 'body'])]
class Inquiry extends Model
{
    use SoftDeletes;

    public function subject(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
