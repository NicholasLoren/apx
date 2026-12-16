<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The rest of the prices module.
 *
 * - `prices.basis`: what the price is for, e.g. "99.99% Cu, LME cash" (FR-31).
 * - `price_quotes`: manual quotes that replace the shown price until they
 *   expire or are ended, each with a reason (FR-33, `prices.override`).
 * - `minerals.demand_*`: reported global demand with its year and source,
 *   entered by staff and never shown as live (FR-32).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prices', fn (Blueprint $table) => $table->string('basis', 120)->nullable()->after('unit'));

        Schema::create('price_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mineral_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 18, 4);
            $table->string('unit', 40);
            $table->string('basis', 120)->nullable();
            $table->string('reason', 500);
            $table->timestamp('expires_at');
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['mineral_id', 'expires_at']);
        });

        Schema::table('minerals', function (Blueprint $table) {
            $table->decimal('demand_value', 18, 3)->nullable();
            $table->string('demand_unit', 20)->nullable();
            $table->unsignedSmallInteger('demand_year')->nullable();
            $table->string('demand_source')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('minerals', fn (Blueprint $table) => $table->dropColumn(['demand_value', 'demand_unit', 'demand_year', 'demand_source']));
        Schema::dropIfExists('price_quotes');
        Schema::table('prices', fn (Blueprint $table) => $table->dropColumn('basis'));
    }
};
