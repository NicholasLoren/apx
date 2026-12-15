<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Background exports (T-15): a list export too large to download straight
 * away runs as a queued job. The file sits on the private disk until it
 * expires (7 days), then the scheduled prune deletes it and the row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('component');
            $table->string('name');
            $table->string('permission');
            $table->string('format', 8);
            $table->json('state');
            $table->string('status', 16)->default('queued')->index();
            $table->unsignedInteger('rows')->nullable();
            $table->string('path')->nullable();
            $table->string('error')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exports');
    }
};
