<?php

use Database\Seeders\PagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CMS pages (FR-122): About, the legal notices, the standards statement
 * (FR-04) and Help Center articles (FR-03), edited in Dashboard → Pages
 * without a deploy. The live columns are what visitors see; `draft` holds
 * unpublished changes until someone publishes them. The current page copy
 * is loaded here so every install starts with the same pages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10)->index(); // page, legal, help
            $table->string('slug', 100)->unique();
            $table->string('section', 40)->nullable(); // Help Center topic
            $table->string('title', 150);
            $table->string('summary', 300);
            $table->longText('body');
            $table->json('draft')->nullable(); // {title, summary, section, body} not yet published
            $table->boolean('under_review')->default(false); // legal: "Draft for legal review" banner (T-31)
            $table->unsignedInteger('sort')->default(0);
            $table->timestamp('published_at')->nullable(); // null = not on the site; else the "last updated" date
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        app(PagesSeeder::class)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
