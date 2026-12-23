<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\Scope;
use App\Support\Format;
use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * An exchange order (FR-73): a buyer's order on an offer, negotiated in its
 * own chat and agreed by both sides. Changes go through
 * App\Support\Exchange\Orders, never straight onto the model.
 */
class Order extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'quantity' => 'float',
            'agreed_at' => 'datetime',
            'pay_by' => 'datetime',
            'paid_at' => 'datetime',
            'payment_reminded_at' => 'datetime',
            'payment_overdue_at' => 'datetime',
            'payment_details_at' => 'datetime',
            'fulfilled_at' => 'datetime',
            'inspection_ends_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'disputed_at' => 'datetime',
            'resolved_at' => 'datetime',
            'buyer_read_at' => 'datetime',
            'seller_read_at' => 'datetime',
            'commission' => 'array', // FR-83: the rule the order was agreed under
            'commission_minor' => 'integer',
            'commission_charged_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->reference ??= static::newReference();
        });
    }

    /** "APX-7K3Q9D2M": short, unambiguous letters and digits, unique. */
    public static function newReference(): string
    {
        do {
            $ref = 'APX-'.Str::upper(Str::of(Str::random(24))->replaceMatches('/[^A-HJ-NP-Z2-9]/i', '')->substr(0, 8));
        } while (strlen($ref) < 12 || static::withTrashed()->where('reference', $ref)->exists());

        return $ref;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id')->withTrashed();
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id')->withTrashed();
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class)->withTrashed();
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(OrderProposal::class)->orderBy('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class)->orderBy('id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(OrderRating::class);
    }

    /** The latest proposal: the terms on the table. */
    public function currentProposal(): ?OrderProposal
    {
        return $this->relationLoaded('proposals') ? $this->proposals->last() : $this->proposals()->reorder('id', 'desc')->first();
    }

    /** Orders the user is a party to. */
    public function scopeInvolving(Builder $query, User $user): void
    {
        $query->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id));
    }

    public function involves(?User $user): bool
    {
        return $user !== null && in_array($user->id, [$this->buyer_id, $this->seller_id], true);
    }

    /** Whether the user may see the order: a party with an own grant, or anyone with the all grant. */
    public function visibleTo(?User $user): bool
    {
        return $user !== null && match ($user->grant('orders.view')) {
            Scope::All => true,
            Scope::Own => $this->involves($user),
            null => false,
        };
    }

    /** The other party, seen from this user. */
    public function counterpart(User $user): ?User
    {
        return $user->id === $this->buyer_id ? $this->seller : $this->buyer;
    }

    public function role(User $user): ?string
    {
        return match ($user->id) {
            $this->buyer_id => 'buyer',
            $this->seller_id => 'seller',
            default => null,
        };
    }

    /** Messages from others the user has not seen. */
    public function unreadFor(User $user): int
    {
        $seen = match ($this->role($user)) {
            'buyer' => $this->buyer_read_at,
            'seller' => $this->seller_read_at,
            default => null,
        };
        if (! $this->role($user)) {
            return 0;
        }

        return $this->messages()->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id))
            ->when($seen, fn ($q) => $q->where('created_at', '>', $seen))->count();
    }

    /** Payments recorded against the order (FR-86), oldest first. */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')->orderBy('id');
    }

    public function latestPayment(): ?Payment
    {
        return $this->payments()->reorder('id', 'desc')->first();
    }

    public function money(?int $minor): ?string
    {
        return $minor === null ? null : Format::money($minor, $this->currency);
    }

    public function quantityLabel(?float $quantity = null): ?string
    {
        $quantity ??= $this->quantity;

        return $quantity === null ? null : Format::quantity($quantity).' '.$this->unit;
    }

    public function paymentMethodName(?string $slug = null): ?string
    {
        $slug ??= $this->payment_method;

        return Lists::name('payment-methods', $slug) ?? $slug;
    }

    public static function handoverName(?string $slug): ?string
    {
        return __(Listing::FULFILMENT[$slug] ?? $slug);
    }
}
