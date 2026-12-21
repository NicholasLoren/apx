<?php

namespace App\Models;

use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One named check made on a listing (FR-46): what, when, by whom, until when. */
class ListingCheck extends Model
{
    /** Every check a listing can show. "identity" is the seller's KYC and is not stored here. */
    #[Translatable]
    public const KINDS = ['identity' => 'Seller identity', 'licence' => 'Licence', 'assay' => 'Assay', 'inspection' => 'Inspection'];

    public const RECORDED = ['licence', 'assay', 'inspection'];

    public const BY = ['apxtract' => 'APXTRACT', 'laboratory' => 'A laboratory', 'inspector' => 'An inspector'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['checked_on' => 'date', 'expires_on' => 'date', 'withdrawn_at' => 'datetime'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }

    public function expired(): bool
    {
        return $this->expires_on !== null && $this->expires_on->isBefore(today());
    }

    public function current(): bool
    {
        return ! $this->withdrawn_at && ! $this->expired();
    }

    /** "Inspection by SGS Kampala on 3 Jan 2027" — never "vetted" without the check's name. */
    public function byLine(): string
    {
        $who = $this->checked_by === 'apxtract' ? config('app.name') : ($this->checker_name ?: self::BY[$this->checked_by]);

        return 'by '.$who.' on '.$this->checked_on->apxDate();
    }
}
