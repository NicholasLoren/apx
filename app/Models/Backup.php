<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One backup run (NFR-07). The file itself is in config('backup.path'). */
#[Fillable(['file', 'size', 'status', 'error', 'offsite', 'meta', 'trigger', 'user_id', 'finished_at', 'pruned_at'])]
class Backup extends Model
{
    protected function casts(): array
    {
        return ['offsite' => 'boolean', 'meta' => 'array', 'finished_at' => 'datetime', 'pruned_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The file on this server, while it is kept. */
    public function path(): ?string
    {
        return $this->file && ! $this->pruned_at ? rtrim(config('backup.path'), '/').'/'.$this->file : null;
    }

    public function available(): bool
    {
        return $this->status === 'done' && ($path = $this->path()) !== null && is_file($path);
    }

    public function sizeLabel(): string
    {
        return $this->size === null ? '' : Format::bytes($this->size);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'done' => $this->pruned_at ? __('Removed after :days days', ['days' => config('backup.keep_days')]) : __('Kept'),
            'failed' => __('Failed'),
            default => __('Running'),
        };
    }

    public function triggerLabel(): string
    {
        return match ($this->trigger) {
            'manual' => $this->user ? __('By :name', ['name' => $this->user->name]) : __('By hand'),
            'command' => __('From the command line'),
            default => __('Daily schedule'),
        };
    }

    /** The newest backup that worked. */
    public static function lastGood(): ?self
    {
        return static::where('status', 'done')->latest('id')->first();
    }
}
