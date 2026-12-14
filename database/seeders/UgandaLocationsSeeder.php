<?php

namespace Database\Seeders;

use App\Support\Locations\Reconciler;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds Uganda's districts, counties, sub-counties, parishes and villages from
 * kusaasira/uganda-geo (D-14). Matches on the package's ids (`source_id`), not on
 * names, because names repeat across the country.
 *
 * Idempotent and additive: it inserts units that are missing and never changes
 * or deletes an existing row, so staff edits survive a re-run (for example
 * counties moved into a newly created district, D-13).
 */
class UgandaLocationsSeeder extends Seeder
{
    /** Folder holding districts.json … villages.json. Tests point this at a fixture. */
    public string $dataPath;

    private const LEVELS = [
        // table, json file, parent json key, parent table, parent fk
        ['districts', 'districts', null, null, null],
        ['counties', 'counties', 'district', 'districts', 'district_id'],
        ['sub_counties', 'sub_counties', 'county', 'counties', 'county_id'],
        ['parishes', 'parishes', 'subcounty', 'sub_counties', 'sub_county_id'],
        ['villages', 'villages', 'parish', 'parishes', 'parish_id'],
    ];

    public function __construct()
    {
        $this->dataPath = base_path('vendor/kusaasira/uganda-geo/src/Uganda/Data');
    }

    public function run(): void
    {
        foreach (self::LEVELS as [$table, $file, $parentKey, $parentTable, $parentFk]) {
            $rows = json_decode(file_get_contents("{$this->dataPath}/{$file}.json"), true, flags: JSON_THROW_ON_ERROR);
            $parentIds = $parentTable ? DB::table($parentTable)->whereNotNull('source_id')->pluck('id', 'source_id') : null;
            $existing = DB::table($table)->whereNotNull('source_id')->pluck('source_id')->flip();
            // Duplicates retired by apx:locations:reconcile are never re-imported (T-23).
            if ($table === 'counties') {
                foreach (array_keys(Reconciler::changes()['retired_counties']) as $retired) {
                    $existing[$retired] = true;
                }
            }
            $now = now();

            $inserts = collect($rows)->reject(fn (array $row) => $existing->has((int) $row['id']))->map(function (array $row) use ($table, $parentKey, $parentFk, $parentIds, $now) {
                $name = self::cleanName($row['name']);
                $record = ['source_id' => (int) $row['id'], 'name' => $name, 'created_at' => $now, 'updated_at' => $now];

                if ($table === 'districts') {
                    $record['slug'] = Str::slug($name);
                } else {
                    // Skip a unit whose parent is missing rather than attach it wrongly.
                    $parentId = $parentIds[(int) $row[$parentKey]] ?? null;
                    if ($parentId === null) {
                        return null;
                    }
                    $record[$parentFk] = $parentId;
                }

                return $record;
            })->filter();

            foreach ($inserts->chunk(1000) as $chunk) {
                DB::table($table)->insertOrIgnore($chunk->values()->all());
            }

            $this->command?->info(sprintf('%s: %d in source, %d in table', $table, count($rows), DB::table($table)->count()));
        }
    }

    /** "AREMBWOLA  NORTH" → "Arembwola North"; keeps Roman numerals ("Kisenyi II"). */
    public static function cleanName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        if ($name !== mb_strtoupper($name)) {
            return $name;
        }

        return collect(explode(' ', $name))
            ->map(fn (string $word) => preg_match('/^[IVX]+$/', $word) ? $word : mb_convert_case($word, MB_CASE_TITLE))
            ->implode(' ');
    }
}
