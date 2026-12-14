<?php

namespace Database\Seeders;

use App\Models\ListingType;
use App\Models\MineralGroup;
use Illuminate\Database\Seeder;

/**
 * Fixed starting vocabularies from the FRD (FR-20, FR-40). Idempotent:
 * existing rows keep any name an admin has edited. Districts are loaded
 * from the content spreadsheet (P0-19), not here.
 */
class TaxonomySeeder extends Seeder
{
    public const MINERAL_GROUPS = [
        'metals' => 'Metals',
        'energy-transition' => 'Energy-transition minerals',
        'industrial' => 'Industrial minerals',
        'dimension-stone' => 'Dimension stone',
        'geothermal' => 'Geothermal',
    ];

    public const LISTING_TYPES = [
        'mine' => 'Mine',
        'ore' => 'Ore',
        'tailings' => 'Tailings',
        'equipment' => 'Equipment',
        'claim-or-property' => 'Claim or property',
    ];

    public function run(): void
    {
        foreach (array_keys(self::MINERAL_GROUPS) as $sort => $slug) {
            MineralGroup::firstOrCreate(['slug' => $slug], ['name' => self::MINERAL_GROUPS[$slug], 'sort' => $sort]);
        }

        foreach (array_keys(self::LISTING_TYPES) as $sort => $slug) {
            ListingType::firstOrCreate(['slug' => $slug], ['name' => self::LISTING_TYPES[$slug], 'sort' => $sort]);
        }
    }
}
