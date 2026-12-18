<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-123: mineral news. A short summary in our own words with the source,
 * its date and a link; never the article. Nothing shows until someone with
 * `news.publish` publishes it. The roles seeder grants the new permissions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_items', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->text('summary');
            $table->string('country', 2); // NewsItem::COUNTRIES
            $table->string('source_name', 120);
            $table->string('source_url', 500)->unique(); // one item per article
            $table->date('source_date');
            $table->string('claimed_by', 160)->nullable(); // who made a discovery claim
            $table->timestamp('published_at')->nullable()->index();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mineral_news_item', function (Blueprint $table) {
            $table->foreignId('mineral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('news_item_id')->constrained()->cascadeOnDelete();
            $table->primary(['mineral_id', 'news_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mineral_news_item');
        Schema::dropIfExists('news_items');
    }
};
