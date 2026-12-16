<?php

namespace App\Models;

use App\Enums\ConsultationStatus;
use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'name', 'email', 'service', 'details', 'source'])]
class Consultation extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['status' => ConsultationStatus::class, 'booked_for' => 'datetime'];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function serviceLabel(): string
    {
        return Lists::name('services', $this->service) ?? ucfirst(str_replace('-', ' ', $this->service));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
