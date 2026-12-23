<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** P0-16: each KYC file records the disk it is on, so a storage bucket can be switched on later. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_files', function (Blueprint $table) {
            $table->string('disk', 32)->default('local')->after('path');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_files', function (Blueprint $table) {
            $table->dropColumn('disk');
        });
    }
};
