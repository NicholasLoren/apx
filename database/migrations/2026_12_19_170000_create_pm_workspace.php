<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** FR-91: a light workspace on project-management orders: milestones and a weekly note. Files are the order's. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->date('due_on')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('service_order_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('week_of'); // the Monday
            $table->text('body');
            $table->timestamps();
            $table->unique(['service_order_id', 'week_of']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_notes');
        Schema::dropIfExists('service_order_milestones');
    }
};
