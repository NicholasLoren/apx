<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Mineral;
use App\Models\MineralGroup;
use App\Support\HomeContent;
use App\Support\Prices\PriceFeeds;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Idempotent: the atlas minerals from the planning inventory (FRD §6). New rows
 * are created; a row that exists keeps every edit made in Dashboard → Atlas
 * content, and only gets the inventory text if it has none yet. Districts are
 * linked (FR-22) once the districts exist, and only to a mineral with no
 * districts that staff have never edited.
 */
class MineralsSeeder extends Seeder
{
    /** name, formula, group slug, district names, stated resource, stage, specimen photo */
    public const ROWS = [
        ['Copper', 'Cu', 'metals', 'Kasese, Kotido, Bushenyi, Mbarara', '6.5 Mt @ 1.77% Cu', 'stated', 'copper'],
        ['Cobalt', 'Co', 'energy-transition', 'Kasese', '5.5 Mt @ 0.17% Co', 'stated', 'cobaltite'],
        ['Gold', 'Au', 'metals', 'Buhweju, Busia, Mubende, Kasanda, Moroto', null, 'artisanal', 'gold'],
        ['Tin (cassiterite)', 'SnO₂', 'metals', 'Ntungamo, Isingiro, Kabale, Kisoro', 'Kikagati 0.38% Sn; Mwerasandu 0.35%', 'grades', 'cassiterite'],
        ['Tungsten (wolframite)', '(Fe,Mn)WO₄', 'metals', 'Kabale, Kisoro, Mubende, Rakai', '28.4 Mt+ @ 0.15–4%', 'stated', 'wolframite'],
        ['Columbite-tantalite', '(Fe,Mn)(Nb,Ta)₂O₆', 'energy-transition', 'Ntungamo, Bushenyi, Kanungu, Tororo', 'Nb 130 Mt @ 0.20% (Tororo)', 'stated', 'coltan'],
        ['Lithium', 'Li', 'energy-transition', 'Kabale, Ntungamo, Mukono, Mubende', null, 'exploration', 'spodumene'],
        ['Beryllium', 'Be', 'energy-transition', 'Ntungamo, Bushenyi, Kanungu', null, 'exploration', 'beryl'],
        ['Iron ore', 'Fe', 'metals', 'Kabale, Kisoro, Kanungu, Hoima, Moroto, Kotido', '326.77 Mt @ 40–65% Fe (south-west)', 'stated', 'hematite'],
        ['Rare earths', 'REE', 'energy-transition', 'Manafwa, Tororo, Bugiri, Bugweri, Iganga', '73.6 Mt @ 0.32% (Tororo)', 'stated', 'monazite'],
        ['Graphite', 'C', 'energy-transition', 'Kitgum', '24.5 Mt measured @ 6–8% C', 'stated', null],
        ['Phosphates', 'Ca₅(PO₄)₃F', 'industrial', 'Tororo, Manafwa, Napak', '230 Mt @ 13.1% (Sukulu)', 'stated', 'apatite'],
        ['Vermiculite', '(Mg,Fe)₃(Si,Al)₄O₁₀(OH)₂', 'industrial', 'Tororo, Manafwa', '54.9 Mt (Manafwa)', 'stated', 'vermiculite'],
        ['Marble', 'CaCO₃', 'industrial', 'Moroto, Kaabong, Moyo', 'Over 1 Bt (Karamoja)', 'stated', null],
    ];

    public function run(): void
    {
        $groups = MineralGroup::pluck('id', 'slug');
        // The minerals migration runs this before mineral_district exists.
        $linking = Schema::hasTable('mineral_district');
        $districts = $linking ? District::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower($name) => $id]) : collect();

        foreach (self::ROWS as $i => [$name, $formula, $group, $names, $resource, $stage, $specimen]) {
            $content = ['resource' => $resource, 'stage' => $stage, 'specimen' => $specimen];
            $mineral = Mineral::firstOrCreate(['slug' => Str::slug(Str::before($name, ' ('))], [
                'name' => $name,
                'formula' => $formula,
                'mineral_group_id' => $groups[$group] ?? null,
                'sort' => $i,
            ] + $content);

            if (! $mineral->wasRecentlyCreated && $mineral->resource === null && $mineral->updated_by === null) {
                $mineral->update(array_filter($content));
            }

            if ($linking && $mineral->updated_by === null && ! $mineral->districts()->exists()) {
                $ids = collect(explode(',', $names))->map(fn ($n) => $districts[mb_strtolower(trim($n))] ?? null)->filter()->all();
                $mineral->districts()->syncWithoutDetaching($ids);
            }
        }

        // FR-34: the free World Bank feed for the minerals it covers, once the table exists.
        if (Schema::hasTable('price_feeds')) {
            PriceFeeds::installDefaults(Mineral::pluck('id', 'slug')->all());
        }

        HomeContent::forgetAtlas();
    }
}
