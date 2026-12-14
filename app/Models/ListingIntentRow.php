<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One row of `listing_intents` (FR-40). Use Listing::intents() and syncIntents(). */
class ListingIntentRow extends Model
{
    protected $table = 'listing_intents';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'listing_id';
}
