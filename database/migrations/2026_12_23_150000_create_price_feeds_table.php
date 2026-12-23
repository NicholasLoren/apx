<?php

use App\Support\Prices\PriceFeeds;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FR-34, FR-30: where each mineral's price comes from automatically. One row per mineral
 * with a feed; minerals without one keep prices typed in Dashboard → Prices. Existing
 * installs get the free World Bank feed for the minerals it covers (PriceFeeds::DEFAULTS).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_feeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mineral_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('source', 20); // worldbank, metals_api, metalpriceapi, metals_dev
            $table->string('symbol', 80); // the provider's code or the World Bank column name
            $table->decimal('factor', 20, 8)->default(1); // provider value × factor = price per `unit`
            $table->string('unit', 40); // stored unit, from the "units" list
            $table->string('basis', 120)->nullable();
            $table->unsignedInteger('stale_hours')->nullable(); // overrides Settings → Prices for this feed
            $table->boolean('active')->default(true);
            $table->timestamp('last_success_at')->nullable();
            $table->decimal('last_amount', 18, 4)->nullable();
            $table->date('last_recorded_on')->nullable();
            $table->string('last_error', 255)->nullable();
            $table->timestamp('last_error_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        PriceFeeds::installDefaults(DB::table('minerals')->pluck('id', 'slug')->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('price_feeds');
    }
};
