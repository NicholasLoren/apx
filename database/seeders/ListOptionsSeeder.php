<?php

namespace Database\Seeders;

use App\Models\ListOption;
use Illuminate\Database\Seeder;

/**
 * Starting values for the dropdown lists kept in `list_options` (Settings →
 * Dropdown lists). Idempotent: a value an admin renamed, hid or reordered
 * keeps its changes; one they removed comes back only if it was never there.
 */
class ListOptionsSeeder extends Seeder
{
    public const DEFAULTS = [
        // Short form => label. The short form shows after a price: $9,813 /t.
        'units' => [
            't' => 'per tonne', 'kg' => 'per kg', 'mtu' => 'per mtu', 'oz' => 'per troy ounce', 't LCE' => 'per tonne LCE',
            'ha' => 'per hectare', 'lot' => 'for the lot', 'month' => 'per month',
        ],
        // FR-10 service families.
        'services' => [
            'geology' => 'Exploration and geology',
            'compliance' => 'Licensing and compliance',
            'project-management' => 'Project management',
            'expert-sourcing' => 'Find an expert',
        ],
        'reasons' => [
            'photos' => 'Photos don’t show the material for sale.',
            'assay' => 'Add an assay report or certificate.',
            'price' => 'The price or quantity looks wrong.',
            'licence' => 'The licence number isn’t on the register.',
            'contacts' => 'Remove phone numbers, emails and links from the text.',
            'duplicate' => 'This repeats another of your listings.',
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $list => $options) {
            if (ListOption::where('list', $list)->exists()) {
                continue; // the list has been set up; edits stand
            }
            $sort = 0;
            foreach ($options as $slug => $name) {
                ListOption::create(['list' => $list, 'slug' => $slug, 'name' => $name, 'sort' => $sort++]);
            }
        }
    }
}
