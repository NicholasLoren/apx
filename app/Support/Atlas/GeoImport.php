<?php

namespace App\Support\Atlas;

use App\Models\District;
use App\Models\GeoFeature;
use App\Models\Mineral;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * FR-24: reads geology points from a CSV or GeoJSON file, such as DGSM's mineral
 * occurrence data saved from GIS. Every row needs a place inside Uganda, a source
 * and a date: points without a citation are refused, never guessed.
 *
 * CSV columns (header names, any order): layer, name, commodity, district, type,
 * grade, resource, latitude, longitude, source, source_date.
 * GeoJSON: Point features with the same names as properties.
 */
class GeoImport
{
    public const COLUMNS = ['layer', 'name', 'commodity', 'district', 'type', 'grade', 'resource', 'latitude', 'longitude', 'source', 'source_date'];

    /** @return array{rows: list<array<string, mixed>>, errors: list<string>} */
    public function read(string $path, string $extension, ?string $defaultSource = null, ?string $defaultDate = null): array
    {
        $raw = strtolower($extension) === 'csv' ? $this->csv($path) : $this->geojson($path);
        $minerals = Mineral::get(['id', 'name', 'slug']);
        $districts = District::get(['id', 'name', 'slug']);
        $rows = [];
        $errors = [];

        foreach ($raw as $i => $r) {
            $line = __('Row :n', ['n' => $i + 1]);
            $r = array_change_key_case(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $r));
            $r['source'] = ($r['source'] ?? '') ?: $defaultSource;
            $r['source_date'] = ($r['source_date'] ?? '') ?: $defaultDate;
            $layer = Str::of((string) ($r['layer'] ?? 'occurrence'))->lower()->singular()->toString();
            $lat = $r['latitude'] ?? null;
            $lng = $r['longitude'] ?? null;

            $problem = match (true) {
                ! array_key_exists($layer, GeoFeature::LAYERS) => __('the layer must be occurrence or deposit'),
                blank($r['name'] ?? null) => __('no name'),
                ! is_numeric($lat) || ! is_numeric($lng) => __('no latitude and longitude'),
                $lat < -1.6 || $lat > 4.3 || $lng < 29.5 || $lng > 35.1 => __('the point is outside Uganda'),
                blank($r['source']) => __('no source'),
                ! $this->date($r['source_date']) => __('no source date, or not a date'),
                default => null,
            };
            if ($problem) {
                $errors[] = $line.': '.$problem;

                continue;
            }

            $commodity = (string) ($r['commodity'] ?? '');
            $mineral = $commodity === '' ? null : $minerals->first(fn ($m) => strcasecmp($m->name, $commodity) === 0 || $m->slug === Str::slug($commodity));
            $districtName = (string) ($r['district'] ?? '');
            $district = $districtName === '' ? null : $districts->first(fn ($d) => strcasecmp($d->name, $districtName) === 0 || $d->slug === Str::slug($districtName));

            $rows[] = [
                'layer' => $layer, 'name' => Str::limit((string) $r['name'], 160, ''), 'mineral_id' => $mineral?->id,
                'commodity' => $mineral ? null : (Str::limit($commodity, 120, '') ?: null), 'district_id' => $district?->id,
                'kind' => Str::limit((string) ($r['type'] ?? ''), 120, '') ?: null, 'grade' => Str::limit((string) ($r['grade'] ?? ''), 160, '') ?: null,
                'resource' => Str::limit((string) ($r['resource'] ?? ''), 160, '') ?: null,
                'latitude' => round((float) $lat, 6), 'longitude' => round((float) $lng, 6),
                'source' => Str::limit((string) $r['source'], 255, ''), 'source_date' => $this->date($r['source_date']),
            ];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    private function date(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }
        try {
            return Carbon::parse((string) (preg_match('/^\d{4}$/', (string) $value) ? $value.'-01-01' : $value))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return list<array<string, mixed>> */
    private function csv(string $path): array
    {
        $handle = fopen($path, 'r');
        $head = fgetcsv($handle, escape: '\\');
        if (! $head) {
            return [];
        }
        $head = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $head);
        $rows = [];
        while (($line = fgetcsv($handle, escape: '\\')) !== false && count($rows) < 5000) {
            if ($line === [null]) {
                continue;
            }
            $rows[] = array_combine($head, array_pad(array_slice($line, 0, count($head)), count($head), null));
        }
        fclose($handle);

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private function geojson(string $path): array
    {
        $data = json_decode((string) file_get_contents($path), true);
        $rows = [];
        foreach (array_slice($data['features'] ?? [], 0, 5000) as $f) {
            if (($f['geometry']['type'] ?? null) !== 'Point') {
                continue;
            }
            [$lng, $lat] = $f['geometry']['coordinates'] + [null, null];
            $rows[] = ['latitude' => $lat, 'longitude' => $lng] + (array) ($f['properties'] ?? []);
        }

        return $rows;
    }
}
