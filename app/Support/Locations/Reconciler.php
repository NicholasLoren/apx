<?php

namespace App\Support\Locations;

use App\Models\County;
use App\Models\District;
use App\Support\Auditor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Applies database/data/uganda-location-changes.php (T-23, D-13).
 * Idempotent: a second run changes nothing.
 */
class Reconciler
{
    /**
     * Columns elsewhere in the app that point at a location level, as
     * level => [[table, column], …]. Listings, profiles and orders add theirs
     * here when they are built, so retiring a unit relinks them.
     */
    public const REFERENCES = [
        'districts' => [],
        'counties' => [],
        'sub_counties' => [],
        'parishes' => [],
        'villages' => [],
    ];

    public function __construct(private Auditor $auditor) {}

    public static function changes(): array
    {
        return require database_path('data/uganda-location-changes.php');
    }

    /** District name => [latitude, longitude] (FR-23). */
    public static function centres(): array
    {
        return require database_path('data/uganda-district-centres.php');
    }

    /** @return array{regions: int, retired: int, districts: int, moved: int, centres: int} */
    public function run(): array
    {
        $changes = static::changes();

        return DB::transaction(function () use ($changes) {
            $regions = $this->regions($changes['regions']);
            $retired = $this->retire($changes['retired_counties']);
            [$districts, $moved] = $this->newDistricts($changes['new_districts'], $changes['regions']);
            $centres = $this->fillCentres(static::centres());

            return compact('regions', 'retired', 'districts', 'moved', 'centres');
        });
    }

    private function regions(array $regions): int
    {
        $count = 0;
        foreach ($regions as $region => $names) {
            $count += District::whereIn('name', $names)
                ->where(fn ($q) => $q->whereNull('region')->orWhere('region', '!=', $region))
                ->update(['region' => $region]);
        }

        return $count;
    }

    /** Fills a district's centre only while it is empty, so a corrected point stays. */
    private function fillCentres(array $centres): int
    {
        $count = 0;
        foreach ($centres as $name => [$lat, $lng]) {
            $count += District::where('name', $name)->whereNull('latitude')->update(['latitude' => $lat, 'longitude' => $lng]);
        }

        return $count;
    }

    private function retire(array $retired): int
    {
        $count = 0;
        foreach ($retired as $sourceId => $districtName) {
            $stale = County::where('source_id', $sourceId)->first();
            $kept = $stale ? County::where('name', $stale->name)->where('id', '!=', $stale->id)
                ->whereHas('district', fn ($q) => $q->where('name', $districtName))->first() : null;
            if (! $stale || ! $kept) {
                continue;
            }

            $this->relinkTree('counties', $stale->id, $kept->id);
            $this->deleteTree($stale->id);
            $this->auditor->record('location.county_retired', meta: ['county' => $stale->name, 'source_id' => $sourceId, 'kept_in' => $districtName], system: true);
            $count++;
        }

        return $count;
    }

    /** Point references at the same-named unit under the kept county, level by level. */
    private function relinkTree(string $level, int $from, int $to): void
    {
        foreach (self::REFERENCES[$level] as [$table, $column]) {
            DB::table($table)->where($column, $from)->update([$column => $to]);
        }

        $child = [
            'counties' => ['sub_counties', 'county_id'],
            'sub_counties' => ['parishes', 'sub_county_id'],
            'parishes' => ['villages', 'parish_id'],
            'villages' => null,
        ][$level];
        if (! $child) {
            return;
        }

        [$table, $fk] = $child;
        $targets = DB::table($table)->where($fk, $to)->pluck('id', 'name');
        foreach (DB::table($table)->where($fk, $from)->get(['id', 'name']) as $row) {
            if ($target = $targets[$row->name] ?? null) {
                $this->relinkTree($table, $row->id, $target);
            }
        }
    }

    private function deleteTree(int $countyId): void
    {
        $subs = DB::table('sub_counties')->where('county_id', $countyId)->pluck('id');
        $parishes = DB::table('parishes')->whereIn('sub_county_id', $subs)->pluck('id');
        foreach ($parishes->chunk(1000) as $chunk) {
            DB::table('villages')->whereIn('parish_id', $chunk)->delete();
        }
        DB::table('parishes')->whereIn('id', $parishes)->delete();
        DB::table('sub_counties')->whereIn('id', $subs)->delete();
        DB::table('counties')->where('id', $countyId)->delete();
    }

    /** @return array{0: int, 1: int} districts created, counties moved */
    private function newDistricts(array $districts, array $regions): array
    {
        [$created, $moved] = [0, 0];
        $regionOf = collect($regions)->flatMap(fn ($names, $region) => array_fill_keys($names, $region));

        foreach ($districts as $d) {
            $district = District::firstWhere('name', $d['name']);
            if (! $district) {
                $district = District::create(['name' => $d['name'], 'slug' => Str::slug($d['name']), 'region' => $regionOf[$d['name']] ?? null]);
                $created++;
                $this->auditor->record('location.district_created', $district, ['from' => $d['from'], 'since' => $d['since']], system: true);
            }

            $parent = District::firstWhere('name', $d['from']);
            if (! $parent) {
                continue;
            }

            $counties = County::where('district_id', $parent->id)->whereIn('name', $d['counties'])->get();
            foreach ($counties as $county) {
                $county->update(['district_id' => $district->id]);
                $moved++;
            }
            if ($counties->isNotEmpty()) {
                $this->auditor->record('location.counties_moved', $district, ['from' => $parent->name, 'counties' => $counties->pluck('name')->all()], system: true);
            }
        }

        return [$created, $moved];
    }
}
