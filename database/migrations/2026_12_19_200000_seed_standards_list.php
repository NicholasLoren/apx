<?php

use Database\Seeders\ListOptionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** FR-120: standards become a managed list; the ones services already name are kept in it. */
return new class extends Migration
{
    public function up(): void
    {
        $names = ListOptionsSeeder::DEFAULTS['standards'];
        foreach (DB::table('services')->whereNotNull('standards')->pluck('standards') as $json) {
            foreach ((array) json_decode((string) $json, true) as $name) {
                if (is_string($name) && trim($name) !== '' && ! in_array(trim($name), $names, true)) {
                    $names[Str::limit(Str::slug($name), 40, '')] = trim($name);
                }
            }
        }
        $sort = 0;
        foreach ($names as $slug => $name) {
            DB::table('list_options')->insertOrIgnore(['list' => 'standards', 'slug' => $slug, 'name' => $name, 'sort' => $sort++, 'hidden' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('list_options')->where('list', 'standards')->delete();
    }
};
