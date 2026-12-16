<?php

namespace Database\Seeders;

use App\Enums\ListingStatus;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Mineral;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Part of DemoSeeder: a handful of listings in every state, so the marketplace and the
 * moderation queue have something to show. Photos are the specimen images.
 * Skips if the lister already has listings.
 */
class DemoListingsSeeder extends Seeder
{
    private const ROWS = [
        // title, type, district, minerals, intents, price (USD minor), unit, specs, image, status
        ['Copper sulphide ore, 40 t lot', 'ore', 'kasese', ['copper'], ['sale'], 290000, 't', ['grade' => '1.8% Cu', 'tonnage' => 40], 'chalcopyrite', 'approved'],
        ['Cassiterite tailings, 120 t', 'tailings', 'ntungamo', ['tin'], ['sale', 'joint_venture'], null, null, ['grade' => '0.35% Sn', 'tonnage' => 120], 'cassiterite', 'approved'],
        ['Wolframite concentrate, 8 t', 'ore', 'kabale', ['tungsten'], ['sale'], 27000, 'mtu', ['grade' => '62% WO₃', 'tonnage' => 8], 'wolframite', 'approved'],
        ['Alluvial gold claim, 4.2 ha', 'claim-or-property', 'mubende', ['gold'], ['sale', 'lease', 'joint_venture'], null, null, ['licence' => 'LL 1234', 'area_ha' => 4.2], 'gold', 'pending'],
        ['Columbite-tantalite, 2 t', 'ore', 'kanungu', ['columbite-tantalite'], ['sale'], 14200, 'kg', ['grade' => '28% Ta₂O₅', 'tonnage' => 2], 'coltan', 'pending'],
        ['Exfoliated vermiculite, bagged', 'ore', 'manafwa', ['vermiculite'], ['sale'], 38000, 't', ['tonnage' => 60], 'vermiculite', 'draft'],
    ];

    public function run(): void
    {
        $owner = User::where('email', 'lister@apxtract.test')->first();
        if (! $owner || Listing::withTrashed()->where('owner_id', $owner->id)->exists()) {
            return;
        }
        $staff = User::where('email', 'staff@apxtract.test')->first();

        foreach (self::ROWS as $i => [$title, $type, $district, $minerals, $intents, $price, $unit, $specs, $image, $status]) {
            $listing = Listing::create([
                'owner_id' => $owner->id,
                'listing_type_id' => ListingType::where('slug', $type)->value('id'),
                'district_id' => District::where('slug', $district)->value('id'),
                'title' => $title,
                'body' => "{$title}, held at a site in ".ucfirst($district).' district with all-weather road access. Sampled by an independent geologist; the assay summary is attached. Inspection on site by appointment; buyer arranges transport.',
                'specs' => $specs,
                'price_minor' => $price,
                'currency' => $price ? 'USD' : null,
                'price_unit' => $unit,
            ]);
            $listing->syncIntents($intents);
            $listing->minerals()->sync(Mineral::whereIn('slug', $minerals)->pluck('id'));
            $listing->copyMedia(public_path("images/specimens/{$image}.webp"))->toMediaCollection('images');

            $listing->forceFill(match ($status) {
                'approved' => ['status' => ListingStatus::Approved, 'submitted_at' => now()->subDays(6 - $i), 'published_at' => now()->subDays(5 - $i), 'moderated_by' => $staff?->id],
                'pending' => ['status' => ListingStatus::Pending, 'submitted_at' => now()->subHours(30 - $i * 6)],
                default => [],
            })->save();
        }
    }
}
