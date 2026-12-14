<?php

namespace App\Models;

use App\Enums\ConsultationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'name', 'email', 'service', 'details', 'source'])]
class Consultation extends Model
{
    use SoftDeletes;

    /** Services a visitor can ask about (FR-10 service families). */
    public const SERVICES = [
        'geology' => 'Exploration and geology',
        'compliance' => 'Licensing and compliance',
        'project-management' => 'Project management',
        'expert-sourcing' => 'Find an expert',
    ];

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
        return self::SERVICES[$this->service] ?? ucfirst(str_replace('-', ' ', $this->service));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
