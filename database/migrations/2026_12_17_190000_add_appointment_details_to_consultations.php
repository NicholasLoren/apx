<?php

use Database\Seeders\ListOptionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FR-63: the professional a client needs, the time they would like, how to
 * meet and the fee they were shown. All nullable: older requests have none.
 * The seeder adds the new `experts` list and leaves the other lists alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->string('expert', 40)->nullable()->after('service'); // list_options 'experts' slug
            $table->timestamp('preferred_at')->nullable()->after('details');
            $table->string('mode', 20)->nullable()->after('preferred_at');
            $table->foreignId('district_id')->nullable()->after('mode')->constrained()->nullOnDelete();
            $table->string('fee_shown', 120)->nullable()->after('district_id');
        });

        app(ListOptionsSeeder::class)->run();
    }

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('district_id');
            $table->dropColumn(['expert', 'preferred_at', 'mode', 'fee_shown']);
        });
        DB::table('list_options')->where('list', 'experts')->delete();
        cache()->forget('apx.list.experts');
    }
};
