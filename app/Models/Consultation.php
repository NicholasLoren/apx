<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name', 'email', 'service', 'details', 'source'])]
class Consultation extends Model
{
    /** Services a visitor can ask about (FR-10 service families). */
    public const SERVICES = [
        'geology' => 'Exploration and geology',
        'compliance' => 'Licensing and compliance',
        'project-management' => 'Project management',
        'expert-sourcing' => 'Find an expert',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
