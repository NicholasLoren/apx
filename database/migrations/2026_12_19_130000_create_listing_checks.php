<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vetting levels (FR-46): named checks made on a listing, each with its date
 * and who made it, and which checks each listing type and mineral group needs.
 * Seller identity comes from the seller's KYC (FR-112), not from this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16); // licence, assay, inspection
            $table->string('checked_by', 16)->default('apxtract'); // apxtract, laboratory, inspector
            $table->string('checker_name', 160)->nullable(); // the laboratory or inspector, by name
            $table->string('reference', 120)->nullable();
            $table->date('checked_on');
            $table->date('expires_on')->nullable();
            $table->string('note', 1000)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('withdrawn_at')->nullable();
            $table->string('withdrawn_reason', 1000)->nullable();
            $table->timestamps();
            $table->index(['listing_id', 'kind']);
        });

        Schema::table('listing_types', fn (Blueprint $t) => $t->json('required_checks')->nullable());
        Schema::table('mineral_groups', fn (Blueprint $t) => $t->json('required_checks')->nullable());
    }

    public function down(): void
    {
        Schema::table('mineral_groups', fn (Blueprint $t) => $t->dropColumn('required_checks'));
        Schema::table('listing_types', fn (Blueprint $t) => $t->dropColumn('required_checks'));
        Schema::dropIfExists('listing_checks');
    }
};
