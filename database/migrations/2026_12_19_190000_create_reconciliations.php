<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** FR-84: a difference finance has looked at and resolved, with a note. Unresolved ones stay listed. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliations', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');
            $table->string('issue', 30);
            $table->string('note', 1000);
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['subject_type', 'subject_id', 'issue']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliations');
    }
};
