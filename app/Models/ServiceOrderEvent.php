<?php

namespace App\Models;

use App\Support\Files\Disks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/** One line in a service order's timeline: a step, message, delivery or revision request (FR-70, FR-71). */
class ServiceOrderEvent extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['user_id', 'kind', 'body'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files')->useDisk(Disks::private());
    }
}
