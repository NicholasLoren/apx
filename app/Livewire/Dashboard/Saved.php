<?php

namespace App\Livewire\Dashboard;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** Dashboard → Saved (FR-77): offers you saved and sellers you follow. */
class Saved extends Component
{
    public function unsave(int $listingId): void
    {
        DB::table('saved_offers')->where('user_id', auth()->id())->where('listing_id', $listingId)->delete();
    }

    public function unfollow(int $sellerId): void
    {
        DB::table('followed_sellers')->where('user_id', auth()->id())->where('seller_id', $sellerId)->delete();
    }

    public function render()
    {
        $me = auth()->user();

        return view('livewire.dashboard.saved', [
            'offers' => Listing::whereIn('id', DB::table('saved_offers')->where('user_id', $me->id)->select('listing_id'))->with('type', 'district')->get(),
            'sellers' => User::whereIn('id', DB::table('followed_sellers')->where('user_id', $me->id)->select('seller_id'))
                ->withCount(['listings as live_count' => fn ($q) => $q->published()])->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
