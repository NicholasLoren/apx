<?php

namespace Database\Seeders;

use App\Models\Mineral;
use App\Models\MineralGroup;
use App\Support\HomeContent;
use Illuminate\Database\Seeder;

/** Idempotent: the atlas minerals as rows, so listings can be tagged (FR-40). Edits to existing rows are kept. */
class MineralsSeeder extends Seeder
{
    private const GROUPS = ['metals' => 'metals', 'battery' => 'energy-transition', 'industrial' => 'industrial'];

    public function run(): void
    {
        $groups = MineralGroup::pluck('id', 'slug');

        foreach (HomeContent::minerals() as $i => $m) {
            Mineral::firstOrCreate(['slug' => $m['slug']], [
                'name' => $m['name'],
                'formula' => $m['formula'],
                'mineral_group_id' => $groups[self::GROUPS[$m['group']] ?? ''] ?? null,
                'sort' => $i,
            ]);
        }
    }
}
