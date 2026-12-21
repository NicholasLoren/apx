<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** An enquiry about a listing or profile (FR-44, FR-53). Seen by the owner and staff. */
#[Fillable(['user_id', 'name', 'email', 'phone', 'body', 'intent'])]
class Inquiry extends Model
{
    use SoftDeletes;

    public function subject(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** FR-53: a request to hire rather than a question. */
    public function isHire(): bool
    {
        return $this->intent === 'hire';
    }

    public function subjectTitle(): ?string
    {
        return $this->subject instanceof Profile ? $this->subject->name : $this->subject?->title;
    }

    /** Who receives it: the seller, the expert or the company. */
    public function recipientLabel(): string
    {
        return match (true) {
            $this->subject instanceof Profile && $this->subject->isCompany() => __('the company'),
            $this->subject instanceof Profile => __('the expert'),
            default => __('the seller'),
        };
    }

    /** Where the owner reads it in the dashboard. */
    public function dashboardUrl(): ?string
    {
        return match (true) {
            $this->subject instanceof Profile => route('dashboard.profile', ['kind' => $this->subject->kind, 'tab' => 'enquiries']),
            $this->subject instanceof Listing => route('dashboard.listings.show', ['listing' => $this->subject, 'tab' => 'enquiries']),
            default => null,
        };
    }

    /** The public page it was sent from. */
    public function publicUrl(): ?string
    {
        return match (true) {
            $this->subject instanceof Profile => route('experts.show', $this->subject),
            $this->subject instanceof Listing => route('marketplace.show', $this->subject->slug),
            default => null,
        };
    }
}
