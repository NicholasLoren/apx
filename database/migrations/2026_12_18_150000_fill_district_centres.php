<?php

use App\Support\Locations\Reconciler;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-23: give existing installs their district centres, since deploys run
 * migrations every time but the full seed only when asked. Fills empty points
 * only, like apx:locations:reconcile; a fresh install has no districts yet and
 * gets them from db:seed.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (Reconciler::centres() as $name => [$lat, $lng]) {
            DB::table('districts')->where('name', $name)->whereNull('latitude')->update(['latitude' => $lat, 'longitude' => $lng]);
        }
    }

    public function down(): void
    {
        // Points stay: they may have been corrected by hand since.
    }
};
