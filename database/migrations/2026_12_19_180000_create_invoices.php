<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invoices and receipts (FR-81) for service orders. Finance issues an invoice
 * with lines and the tax as configured; recording its payment (bank transfer
 * or card, until a payment partner exists) turns it into a receipt. Numbers
 * are sequential per year and never reused; an invoice is voided, never deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->foreignId('service_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('client_name', 160); // as issued
            $table->string('client_details', 500)->nullable(); // company, address, TIN
            $table->char('currency', 3);
            $table->json('lines'); // [{description, quantity, unit_minor}]
            $table->unsignedBigInteger('subtotal_minor');
            $table->decimal('vat_rate', 4, 1)->default(0);
            $table->string('vat_label', 40)->default('VAT');
            $table->unsignedBigInteger('vat_minor')->default(0);
            $table->unsignedBigInteger('total_minor');
            $table->json('seller'); // seller details as issued
            $table->date('issued_on');
            $table->date('due_on')->nullable();
            $table->string('status', 12)->default('issued'); // issued, paid, void
            $table->date('paid_on')->nullable();
            $table->string('paid_method', 40)->nullable();
            $table->string('paid_ref', 120)->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['year', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
