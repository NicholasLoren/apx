<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-23: the atlas map loads tiles from OpenStreetMap once a visitor allows
 * maps (D-17). The cookies page and privacy notice say so. The seeder only
 * fills empty installs, so existing ones change here; text staff rewrote stands.
 */
return new class extends Migration
{
    /** page slug => list of [old passage, new passage] */
    private const PASSAGES = [
        'cookies' => [
            [
                'Optional cookies (analytics and marketing) only ever run if you allow them in the cookie banner, and they are off until you do. We do not use any optional cookies yet, and the site loads no fonts, images or scripts from other companies.',
                'Optional extras (analytics, marketing and maps) only ever run if you allow them in the cookie banner, and they are off until you do. We do not use analytics or marketing cookies yet. The only thing the site loads from another organisation is the atlas map, and only once you allow maps.',
            ],
            [
                "| Marketing | Measuring campaigns and showing relevant content on other sites | Not yet. We will list each cookie and provider here before it is used. |\n",
                "| Marketing | Measuring campaigns and showing relevant content on other sites | Not yet. We will list each cookie and provider here before it is used. |\n| Maps | Showing the atlas map. Map images come from the OpenStreetMap Foundation's tile servers, which receive your IP address and browser details. No cookies are set. | On atlas pages, once you allow maps. See the [OpenStreetMap Foundation privacy policy](https://osmfoundation.org/wiki/Privacy_Policy). |\n",
            ],
        ],
        'privacy' => [
            [
                "- Google or X, only if you choose to sign in with them: they learn that you used their account to sign in to APXTRACT, under their own privacy policies.\n",
                "- Google or X, only if you choose to sign in with them: they learn that you used their account to sign in to APXTRACT, under their own privacy policies.\n- The OpenStreetMap Foundation, only if you allow maps: its tile servers receive your IP address and browser details when the atlas map loads, under its own privacy policy.\n",
            ],
        ],
    ];

    public function up(): void
    {
        $this->apply(false);
    }

    public function down(): void
    {
        $this->apply(true);
    }

    /** Each old passage is part of its new one, so going up skips text already changed. */
    private function apply(bool $down): void
    {
        foreach (self::PASSAGES as $slug => $pairs) {
            foreach (DB::table('pages')->where('slug', $slug)->get(['id', 'body', 'draft']) as $page) {
                $body = $page->body;
                $draft = $page->draft ? json_decode($page->draft, true) : null;
                foreach ($pairs as $pair) {
                    [$from, $to] = $down ? array_reverse($pair) : $pair;
                    if ($down || ! str_contains($body, $to)) {
                        $body = str_replace($from, $to, $body);
                    }
                    if (isset($draft['body']) && ($down || ! str_contains($draft['body'], $to))) {
                        $draft['body'] = str_replace($from, $to, $draft['body']); // or publishing the draft would undo this
                    }
                }
                DB::table('pages')->where('id', $page->id)->update([
                    'body' => $body,
                    'draft' => $draft === null ? $page->draft : json_encode($draft),
                ]);
            }
        }
    }
};
