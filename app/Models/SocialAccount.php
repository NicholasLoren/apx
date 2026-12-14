<?php

namespace App\Models;

use App\Enums\SocialProvider;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A Google or X identity linked to a user (D-18). No tokens are stored. */
#[Fillable(['user_id', 'provider', 'provider_user_id', 'email', 'last_used_at'])]
class SocialAccount extends Model
{
    protected function casts(): array
    {
        return ['provider' => SocialProvider::class, 'last_used_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
