<?php

namespace App\Livewire\Exchange;

use App\Models\Listing;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** FR-77: save an offer and follow its seller, from the offer page. Alerts come by notification. */
class SaveOffer extends Component
{
    #[Locked]
    public int $listingId;

    public function mount(Listing $listing): void
    {
        $this->listingId = $listing->id;
    }

    public function toggleSave(): void
    {
        $listing = $this->listing();
        $me = auth()->user() ?? abort(403);
        $row = DB::table('saved_offers')->where('user_id', $me->id)->where('listing_id', $listing->id);
        $row->exists() ? $row->delete() : DB::table('saved_offers')->insert(['user_id' => $me->id, 'listing_id' => $listing->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function toggleFollow(): void
    {
        $listing = $this->listing();
        $me = auth()->user() ?? abort(403);
        abort_if($listing->owner_id === $me->id, 422);
        $row = DB::table('followed_sellers')->where('user_id', $me->id)->where('seller_id', $listing->owner_id);
        $row->exists() ? $row->delete() : DB::table('followed_sellers')->insert(['user_id' => $me->id, 'seller_id' => $listing->owner_id, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function render()
    {
        $listing = $this->listing();
        $me = auth()->user();

        return view('livewire.exchange.save-offer', [
            'listing' => $listing,
            'saved' => $me && DB::table('saved_offers')->where('user_id', $me->id)->where('listing_id', $listing->id)->exists(),
            'following' => $me && DB::table('followed_sellers')->where('user_id', $me->id)->where('seller_id', $listing->owner_id)->exists(),
            'own' => $me?->id === $listing->owner_id,
        ]);
    }

    private function listing(): Listing
    {
        $listing = Listing::findOrFail($this->listingId);
        abort_unless($listing->isPublic(), 404);

        return $listing;
    }
}
