<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The mines register (FR-47): mines whose owners agreed to be listed, with
 * that consent recorded (who, when, how). Operator and exact coordinates show
 * only when the owner agreed to each. A mine can link to its listings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mines', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name', 160);
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locality', 160)->nullable(); // sub-county, parish or village
            $table->string('summary', 2000)->nullable();
            $table->string('operator', 160)->nullable();
            $table->boolean('show_operator')->default(false);
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->boolean('show_coordinates')->default(false);
            $table->string('consent_by', 160)->nullable(); // the owner or their representative
            $table->string('consent_role', 120)->nullable();
            $table->date('consent_on')->nullable();
            $table->string('consent_method', 16)->nullable(); // letter, email, in-person, phone
            $table->string('consent_note', 1000)->nullable();
            $table->timestamp('consent_withdrawn_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mine_mineral', function (Blueprint $table) {
            $table->foreignId('mine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mineral_id')->constrained()->cascadeOnDelete();
            $table->primary(['mine_id', 'mineral_id']);
        });

        Schema::table('listings', fn (Blueprint $t) => $t->foreignId('mine_id')->nullable()->after('district_id')->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('listings', fn (Blueprint $t) => $t->dropConstrainedForeignId('mine_id'));
        Schema::dropIfExists('mine_mineral');
        Schema::dropIfExists('mines');
    }
};
