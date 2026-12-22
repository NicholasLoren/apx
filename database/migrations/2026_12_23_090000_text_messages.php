<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-130: text messages. A person adds a mobile number and agrees to get updates by text
 * (the date they agreed is kept); each message sent is logged with its status and cost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->timestamp('sms_consented_at')->nullable()->after('phone');
        });

        Schema::create('text_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('to', 20);
            $table->string('body', 480);
            $table->string('kind', 40); // the notification it came from, or "test"
            $table->string('status', 12)->default('queued'); // queued, sent, failed
            $table->string('provider_id', 100)->nullable();
            $table->string('cost', 30)->nullable();
            $table->string('error', 255)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('text_messages');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['phone', 'sms_consented_at']));
    }
};
