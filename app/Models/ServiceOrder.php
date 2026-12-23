<?php

namespace App\Models;

use App\Enums\ServiceOrderStatus;
use App\Support\Format;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/** FR-70: work a client asks for, delivered by staff or an expert, approved by the client. */
class ServiceOrder extends Model
{
    use SoftDeletes;

    #[Translatable]
    public const TYPES = [
        'package' => 'Service package',
        'custom' => 'Custom work',
        'marketplace' => 'Marketplace support',
        'expert-hire' => 'Expert hire',
        'sourcing' => 'Sourcing',
        'pm' => 'Project management',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => ServiceOrderStatus::class, 'due_on' => 'date', 'submitted_at' => 'datetime', 'started_at' => 'datetime',
            'delivered_at' => 'datetime', 'approved_at' => 'datetime', 'closed_at' => 'datetime', 'cancelled_at' => 'datetime',
            'price_minor' => 'integer', 'revisions' => 'integer',
            'disputed_at' => 'datetime', 'dispute_settled_at' => 'datetime', 'dispute_refund_minor' => 'integer',
            'commission' => 'array', 'commission_minor' => 'integer', 'commission_charged_at' => 'datetime', // FR-83
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ServiceOrder $order) {
            $order->reference ??= static::newReference();
        });
    }

    /** "SRV-7K3Q9D2M". */
    public static function newReference(): string
    {
        do {
            $ref = 'SRV-'.Str::upper(Str::of(Str::random(24))->replaceMatches('/[^A-HJ-NP-Z2-9]/i', '')->substr(0, 8));
        } while (strlen($ref) < 12 || static::withTrashed()->where('reference', $ref)->exists());

        return $ref;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id')->withTrashed();
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id')->withTrashed();
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(ServicePackage::class, 'service_package_id');
    }

    public function providerService(): BelongsTo
    {
        return $this->belongsTo(ProviderService::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ServiceOrderEvent::class)->orderBy('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function scopeInvolving(Builder $q, User $user): Builder
    {
        return $q->where(fn ($q) => $q->where('client_id', $user->id)->orWhere('assignee_id', $user->id));
    }

    public function involves(User $user): bool
    {
        return $this->client_id === $user->id || $this->assignee_id === $user->id;
    }

    /** 'client', 'assignee' or null. */
    public function role(User $user): ?string
    {
        return match (true) {
            $this->client_id === $user->id => 'client',
            $this->assignee_id === $user->id => 'assignee',
            default => null,
        };
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? ucfirst($this->type));
    }

    public function priceLabel(): ?string
    {
        return $this->price_minor === null ? null : Format::money($this->price_minor, $this->currency ?? 'USD');
    }

    /** The latest delivery, with its files. */
    public function latestDelivery(): ?ServiceOrderEvent
    {
        return $this->events()->where('kind', 'delivery')->reorder('id', 'desc')->first();
    }

    /** FR-72 outcomes. */
    #[Translatable]
    public const DISPUTE_OUTCOMES = ['refund' => 'Full refund', 'part-refund' => 'Part refund', 'none' => 'No refund'];

    public function disputeOpen(): bool
    {
        return $this->disputed_at !== null && $this->dispute_settled_at === null;
    }

    /** FR-91: the project-management workspace. */
    public function milestones(): HasMany
    {
        return $this->hasMany(ServiceOrderMilestone::class)->orderBy('sort')->orderBy('id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ServiceOrderNote::class)->orderByDesc('week_of');
    }

    public function hasWorkspace(): bool
    {
        return $this->type === 'pm' && in_array($this->status, [ServiceOrderStatus::Active, ServiceOrderStatus::Delivered, ServiceOrderStatus::InRevision, ServiceOrderStatus::Approved, ServiceOrderStatus::Closed], true);
    }
}
