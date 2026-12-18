<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A milestone in a project-management workspace (FR-91). */
class ServiceOrderMilestone extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'done_at' => 'datetime'];
    }

    public function late(): bool
    {
        return ! $this->done_at && $this->due_on && $this->due_on->isBefore(today());
    }
}
