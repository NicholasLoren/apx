<?php

use Database\Seeders\PagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-24, FR-25: Help on reading the atlas map and, for the team, on geology points, map
 * servers and the cadastre link; the privacy notice mentions map servers. Each sentence
 * changes only where it still reads as shipped.
 */
return new class extends Migration
{
    /** [slug, as shipped, updated] */
    private const UPDATES = [
        ['privacy', '- The OpenStreetMap Foundation, only if you allow maps: its tile servers receive your IP address and browser details when the atlas map loads, under its own privacy policy.', '- The OpenStreetMap Foundation, only if you allow maps: its tile servers receive your IP address and browser details when the atlas map loads, under its own privacy policy. If the map offers geology or licence-area layers from another map server (credited on the map), that server receives the same details when you switch the layer on.'],
        ['team-content', '- **Atlas content**: each mineral\'s text, districts, stated resource (with its source), photo and 3D model.', '- **Atlas content**: each mineral\'s text, districts, stated resource (with its source), photo and 3D model. The geology points on the map and the cadastre link: see [Geology on the map and the cadastre](/help/team-geology-map).'],
    ];

    private const ARTICLES = ['atlas-map', 'team-geology-map'];

    public function up(): void
    {
        app(PagesSeeder::class)->run(); // adds only the articles that are missing
        $this->swap(0, 1);
    }

    public function down(): void
    {
        DB::table('pages')->whereIn('slug', self::ARTICLES)->delete();
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        foreach (self::UPDATES as $u) {
            [$slug, $find, $put] = [$u[0], $u[$from + 1], $u[$to + 1]];
            $body = DB::table('pages')->where('slug', $slug)->value('body');
            if (is_string($body) && substr_count($body, $find) === 1 && ($from === 1 || ! str_contains($body, $put))) {
                DB::table('pages')->where('slug', $slug)->update(['body' => str_replace($find, $put, $body)]);
            }
        }
    }
};
