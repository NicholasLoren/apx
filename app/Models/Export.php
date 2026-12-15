<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A background export (T-15). `state` is the list's filters, search, sort and
 * column choice when the export was asked for; the job rebuilds the list from
 * it, as the person who asked, so they get exactly what they could see.
 */
class Export extends Model
{
    use Prunable;

    /** Days a finished file stays available. */
    public const KEEP_DAYS = 7;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'state' => 'array',
            'finished_at' => 'datetime',
            'downloaded_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isReady(): bool
    {
        return $this->status === 'ready' && $this->path && $this->expires_at?->isFuture();
    }

    public function fileName(): string
    {
        return $this->name.'-'.$this->created_at->format('Y-m-d').'.'.$this->format;
    }

    /** Expired files, and anything stuck for a day, go. */
    public function prunable(): Builder
    {
        return static::where('expires_at', '<=', now())
            ->orWhere(fn ($q) => $q->whereIn('status', ['queued', 'running', 'failed'])->where('created_at', '<=', now()->subDay()));
    }

    protected function pruning(): void
    {
        if ($this->path) {
            Storage::disk('local')->delete($this->path);
        }
    }
}
