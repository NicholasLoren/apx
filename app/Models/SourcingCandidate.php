<?php

namespace App\Models;

use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One professional or company on a brief's shortlist (FR-101). */
class SourcingCandidate extends Model
{
    #[Translatable]
    public const DECISIONS = ['pending' => 'Waiting for you', 'accepted' => 'Accepted', 'rejected' => 'Not suitable'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function brief(): BelongsTo
    {
        return $this->belongsTo(SourcingBrief::class, 'sourcing_brief_id');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }
}
