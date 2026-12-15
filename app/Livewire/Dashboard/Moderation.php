<?php

namespace App\Livewire\Dashboard;

use App\Enums\ListingStatus;
use App\Enums\Permission;
use App\Models\Listing;
use App\Support\Marketplace\Listings;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Listing moderation (FR-43): the queue on the left, the listing on the right.
 * Approve, ask for changes with a reason, or take a live listing down. Oldest
 * first; after a decision the next listing opens. Keys: J/K move, A approve,
 * C ask for changes.
 */
class Moderation extends Component
{
    public const SHOWN = 100;

    /** Reasons moderators give most often; the text stays editable. */
    public const REASONS = [
        'Photos don’t show the material for sale.',
        'Add an assay report or certificate.',
        'The price or quantity looks wrong.',
        'The licence number isn’t on the register.',
        'Remove phone numbers, emails and links from the text.',
        'This repeats another of your listings.',
    ];

    #[Url(except: 'pending')]
    public string $status = 'pending';

    #[Url(as: 'l', except: null)]
    public ?int $viewing = null;

    /** 'reject' or 'takedown' while the reason form is open. */
    public ?string $deciding = null;

    public string $reason = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::ListingsModerate->value), 403);
    }

    public function updatedStatus(): void
    {
        abort_unless(array_key_exists($this->status, $this->tabs()), 422);
        [$this->viewing, $this->deciding] = [null, null];
    }

    public function select(int $id): void
    {
        $this->viewing = $id;
        $this->deciding = null;
        $this->resetValidation();
    }

    public function approve(int $id, Listings $listings): void
    {
        $listing = Listing::findOrFail($id);
        $next = $this->nextAfter($id);
        $listings->approve(auth()->user(), $listing);
        $this->viewing = $next;
        $this->notice = "L-{$listing->id} \"{$listing->title}\" is live. The seller has been emailed.";
    }

    public function decide(string $kind): void
    {
        abort_unless(in_array($kind, ['reject', 'takedown'], true), 422);
        $this->viewing ??= $this->queue()->first()?->id;
        abort_unless($this->viewing, 422);
        $this->deciding = $kind;
        $this->reason = '';
        $this->resetValidation();
    }

    public function cancelDecision(): void
    {
        $this->deciding = null;
        $this->resetValidation();
    }

    public function confirm(Listings $listings): void
    {
        $this->resetValidation();
        $listing = Listing::findOrFail($this->viewing);
        $next = $this->nextAfter($listing->id);
        match ($this->deciding) {
            'reject' => $listings->reject(auth()->user(), $listing, $this->reason),
            'takedown' => $listings->takeDown(auth()->user(), $listing, $this->reason),
            default => abort(422),
        };
        $this->notice = $this->deciding === 'reject'
            ? "L-{$listing->id} sent back to the seller with your reason."
            : "L-{$listing->id} was taken down and is no longer public.";
        $this->deciding = null;
        $this->viewing = $next;
    }

    /** @return array<string, string> */
    private function tabs(): array
    {
        return ['pending' => 'Waiting', 'approved' => 'Live', 'rejected' => 'Sent back', 'taken_down' => 'Taken down'];
    }

    /** @return Collection<int, Listing> */
    private function queue(): Collection
    {
        $pending = $this->status === 'pending';

        return Listing::with('type', 'district', 'owner', 'media')
            ->where('status', array_key_exists($this->status, $this->tabs()) ? $this->status : 'pending')
            ->orderBy($pending ? 'submitted_at' : 'updated_at', $pending ? 'asc' : 'desc')->orderBy('id')
            ->limit(self::SHOWN)->get();
    }

    /** The listing to open once this one leaves the queue. */
    private function nextAfter(int $id): ?int
    {
        $ids = $this->queue()->pluck('id')->values();
        $i = $ids->search($id);

        return $i === false ? null : ($ids[$i + 1] ?? ($i > 0 ? $ids[$i - 1] : null));
    }

    /**
     * Things a moderator should look at twice.
     *
     * @return list<string>
     */
    public static function flags(Listing $listing): array
    {
        $text = $listing->title.' '.strip_tags((string) $listing->body);

        return array_values(array_filter([
            preg_match('/[\w.+-]+@[\w-]+\.[\w.]+/', $text) ? 'The text contains an email address.' : null,
            preg_match('/(\+?\d[\s-]?){9,}/', $text) ? 'The text contains what looks like a phone number.' : null,
            preg_match('/(https?:\/\/|www\.)\S+/i', $text) ? 'The text contains a link.' : null,
            $listing->owner && ! $listing->owner->hasVerifiedEmail() ? 'The seller has not verified their email.' : null,
            ($missing = Listings::missing($listing)) ? 'Still missing: '.implode(', ', $missing).'.' : null,
        ]));
    }

    public function render()
    {
        $queue = $this->queue();
        $current = $this->viewing
            ? Listing::with('type', 'district', 'owner', 'minerals', 'intentRows', 'media', 'moderator')->find($this->viewing)
            : $queue->first()?->load('minerals', 'intentRows', 'moderator');

        return view('livewire.dashboard.moderation', [
            'tabs' => $this->tabs(),
            'counts' => ['pending' => Listing::where('status', 'pending')->count()],
            'queue' => $queue,
            'total' => Listing::where('status', array_key_exists($this->status, $this->tabs()) ? $this->status : 'pending')->count(),
            'current' => $current,
            'flags' => $current ? self::flags($current) : [],
            'pending' => $current?->status === ListingStatus::Pending,
            'mine' => $current && $current->owner_id === auth()->id(),
        ]);
    }
}
