<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One activity an offering includes, e.g. "Trenching and pitting" (FR-11). */
#[Fillable(['service_id', 'title', 'sort'])]
class ServiceActivity extends Model
{
    public $timestamps = false;

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
