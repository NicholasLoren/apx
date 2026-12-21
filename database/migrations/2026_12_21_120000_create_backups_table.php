<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** NFR-07: one row per backup run, for Dashboard → Backups. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('file')->nullable();          // file name in backup.path
            $table->unsignedBigInteger('size')->nullable();
            $table->string('status', 16)->default('running'); // running, done, failed
            $table->text('error')->nullable();
            $table->boolean('offsite')->default(false);    // a copy is on backup.disk
            $table->json('meta')->nullable();              // database driver, file count, database size
            $table->string('trigger', 16)->default('schedule'); // schedule, manual, command
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('pruned_at')->nullable();    // the file was removed after keep_days
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
    }
};
