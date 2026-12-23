<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-24: the atlas map's geology. Points staff add or import from DGSM (or another cited
 * source): mineral occurrences and deposits, each with its source and date. None ship
 * with the install: the map never shows invented points.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geo_features', function (Blueprint $table) {
            $table->id();
            $table->string('layer', 16)->index(); // occurrence, deposit
            $table->string('name', 160);
            $table->foreignId('mineral_id')->nullable()->constrained()->nullOnDelete();
            $table->string('commodity', 120)->nullable(); // as the source names it, when no mineral matches
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 120)->nullable(); // deposit type, e.g. "Vein", "Pegmatite"
            $table->string('grade', 160)->nullable();
            $table->string('resource', 160)->nullable();
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->string('source', 255);
            $table->date('source_date');
            $table->boolean('published')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geo_features');
    }
};
