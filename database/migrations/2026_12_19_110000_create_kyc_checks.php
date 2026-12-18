<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Identity checks (FR-112, D-23): one row per submission, the files beside it
 * encrypted on the private disk. Also T-41: KYC decisions leave the Staff
 * moderator role for the new KYC officer role, without undoing other edits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12)->default('person'); // person, company
            $table->string('status', 16)->default('pending')->index(); // pending, verified, rejected, more_info, expired
            $table->string('legal_name', 160);
            $table->string('id_type', 24);
            $table->date('id_expires_on')->nullable();
            $table->string('address_type', 24);
            $table->date('address_dated')->nullable();
            $table->string('company_name', 160)->nullable();
            $table->string('registration_number', 60)->nullable();
            $table->string('licence_number', 60)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 1000)->nullable();
            $table->timestamp('expiry_reminded_at')->nullable();
            $table->timestamp('files_deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('kyc_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kyc_check_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16); // selfie, identity, address, registration
            $table->string('path');
            $table->string('mime', 80);
            $table->unsignedInteger('size');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('identity_verified_at')->nullable()->after('email_verified_at');
            $table->timestamp('kyc_skipped_at')->nullable()->after('identity_verified_at');
        });

        // T-41: take KYC (opening documents and deciding) from Staff moderator where it is still there; the roles screen stays the source of truth otherwise.
        if (Schema::hasTable('roles') && Schema::hasTable('permissions')) {
            $role = DB::table('roles')->where('name', 'staff')->value('id');
            $permissions = DB::table('permissions')->whereIn('name', ['kyc.decide', 'kyc.browse', 'kyc.view'])->pluck('id');
            if ($role && $permissions->isNotEmpty()) {
                DB::table('role_has_permissions')->where('role_id', $role)->whereIn('permission_id', $permissions)->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['identity_verified_at', 'kyc_skipped_at']));
        Schema::dropIfExists('kyc_files');
        Schema::dropIfExists('kyc_checks');
    }
};
