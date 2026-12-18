<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** FR-49: which documents each listing type needs before it can be submitted, from the "document-kinds" list. */
return new class extends Migration
{
    private const KINDS = ['assay-certificate' => 'Assay certificate', 'licence' => 'Mineral licence or permit', 'proof-of-ownership' => 'Proof of ownership',
        'export-permit' => 'Export permit', 'test-work' => 'Test-work or metallurgical report', 'survey-report' => 'Survey or geological report',
        'purchase-invoice' => 'Purchase invoice', 'other' => 'Other document'];

    public function up(): void
    {
        Schema::table('listing_types', fn (Blueprint $t) => $t->json('required_documents')->nullable());
        $sort = 0;
        foreach (self::KINDS as $slug => $name) {
            DB::table('list_options')->insertOrIgnore(['list' => 'document-kinds', 'slug' => $slug, 'name' => $name, 'sort' => $sort++, 'hidden' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('list_options')->where('list', 'document-kinds')->delete();
        Schema::table('listing_types', fn (Blueprint $t) => $t->dropColumn('required_documents'));
    }
};
