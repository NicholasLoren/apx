<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-35: what buyers in Uganda pay, kept apart from the international
 * benchmark in `prices`. Several entries a day are fine: one per place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mineral_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('price_minor');
            $table->string('currency', 3);
            $table->string('unit', 40); // list_options 'units' slug
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->string('place', 120)->nullable(); // market, town or buying centre
            $table->date('recorded_on');
            $table->string('source');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['mineral_id', 'recorded_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_prices');
    }
};
