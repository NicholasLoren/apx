<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * FR-22: a mineral's districts become links to canonical districts instead of
 * a list of names, so a district page and the atlas filter can never disagree
 * and no district is stored as free text. Names that match no district are
 * written to the log and dropped; staff pick them again in Dashboard → Atlas
 * content.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mineral_district', function (Blueprint $table) {
            $table->foreignId('mineral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->string('note')->nullable();
            $table->primary(['mineral_id', 'district_id']);
            $table->index('district_id');
        });

        // Spellings in the planning inventory that differ from the district table.
        $aliases = ['kassanda' => 'kasanda'];
        $districts = DB::table('districts')->pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower($name) => $id]);

        foreach (DB::table('minerals')->whereNotNull('districts')->get(['id', 'name', 'districts']) as $mineral) {
            $rows = [];
            foreach (json_decode($mineral->districts, true) ?: [] as $name) {
                $key = mb_strtolower(trim((string) $name));
                $id = $districts[$aliases[$key] ?? $key] ?? null;
                if ($id) {
                    $rows[$id] = ['mineral_id' => $mineral->id, 'district_id' => $id];
                } else {
                    Log::warning("mineral_district: \"$name\" on {$mineral->name} matches no district and was dropped.");
                }
            }
            DB::table('mineral_district')->insertOrIgnore(array_values($rows));
        }

        Schema::table('minerals', fn (Blueprint $table) => $table->dropColumn('districts'));
    }

    public function down(): void
    {
        Schema::table('minerals', fn (Blueprint $table) => $table->json('districts')->nullable()->after('mineral_group_id'));

        $names = DB::table('mineral_district')->join('districts', 'districts.id', '=', 'mineral_district.district_id')
            ->orderBy('districts.name')->get(['mineral_id', 'districts.name'])->groupBy('mineral_id');
        foreach ($names as $mineralId => $rows) {
            DB::table('minerals')->where('id', $mineralId)->update(['districts' => json_encode($rows->pluck('name')->all())]);
        }

        Schema::drop('mineral_district');
    }
};
