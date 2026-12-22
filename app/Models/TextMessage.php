<?php

namespace App\Models;

use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One text message (SMS) sent or tried (FR-130). Removed with the old notifications (Settings → Retention). */
class TextMessage extends Model
{
    #[Translatable]
    public const STATUSES = ['queued' => 'Waiting', 'sent' => 'Sent', 'failed' => 'Failed'];

    protected $fillable = ['user_id', 'to', 'body', 'kind', 'status', 'provider_id', 'cost', 'error', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The number with its middle hidden (+256 77•••• 123), for lists. */
    public function maskedTo(): string
    {
        $n = $this->to;

        return strlen($n) > 8 ? substr($n, 0, 6).str_repeat('•', strlen($n) - 9).substr($n, -3) : $n;
    }
}
