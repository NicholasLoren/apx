<?php

namespace App\Models;

use App\Enums\KycStatus;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One identity check submission (FR-112). Its files are encrypted at rest (KycFile). */
class KycCheck extends Model
{
    #[Translatable]
    public const ID_TYPES = ['national-id' => 'National ID', 'passport' => 'Passport', 'driving-licence' => 'Driving licence'];

    #[Translatable]
    public const ADDRESS_TYPES = ['bank-statement' => 'Bank statement (last three months)', 'utility-bill' => 'Utility bill', 'official-letter' => 'Official letter'];

    #[Translatable]
    public const FILE_KINDS = ['selfie' => 'Selfie', 'identity' => 'Identity document', 'address' => 'Proof of address', 'registration' => 'Company registration'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => KycStatus::class, 'id_expires_on' => 'date', 'address_dated' => 'date', 'submitted_at' => 'datetime',
            'decided_at' => 'datetime', 'expiry_reminded_at' => 'datetime', 'files_deleted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by')->withTrashed();
    }

    public function files(): HasMany
    {
        return $this->hasMany(KycFile::class);
    }

    public function isCompany(): bool
    {
        return $this->kind === 'company';
    }
}
