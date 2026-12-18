<?php

namespace App\Support\Exchange;

use App\Models\Listing;
use App\Models\User;
use App\Notifications\OfferAlert;
use Illuminate\Support\Facades\DB;

/** FR-77: who to tell about an offer, and when. */
class Alerts
{
    /** A listing went live: tell the people who follow its seller. */
    public static function published(Listing $listing): void
    {
        $ids = DB::table('followed_sellers')->where('seller_id', $listing->owner_id)->pluck('user_id');
        User::whereIn('id', $ids)->whereNull('suspended_at')->each(fn (User $u) => $u->notify(new OfferAlert($listing, 'new')));
    }

    /** A live offer changed: tell those who saved it if it got cheaper or is taking orders again. */
    public static function changed(Listing $listing): void
    {
        if (! $listing->isPublic()) {
            return;
        }
        $cheaper = $listing->wasChanged('price_minor') && $listing->getOriginal('price_minor') !== null && $listing->price_minor !== null && $listing->price_minor < $listing->getOriginal('price_minor');
        $back = $listing->wasChanged('paused_at') && $listing->paused_at === null && $listing->getOriginal('paused_at') !== null;
        if (! $cheaper && ! $back) {
            return;
        }
        $ids = DB::table('saved_offers')->where('listing_id', $listing->id)->pluck('user_id');
        User::whereIn('id', $ids)->where('id', '!=', $listing->owner_id)->whereNull('suspended_at')
            ->each(fn (User $u) => $u->notify(new OfferAlert($listing, $cheaper ? 'cheaper' : 'back')));
    }
}
