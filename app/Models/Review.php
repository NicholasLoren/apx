<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** FR-71: the client's rating and feedback when approving a service order. */
class Review extends Model
{
    protected $fillable = ['user_id', 'profile_id', 'rating', 'body', 'public_consent'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'public_consent' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
