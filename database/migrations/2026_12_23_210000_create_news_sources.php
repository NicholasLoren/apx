<?php

use App\Support\News\NewsFeeds;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-123: news sources whose RSS or Atom feeds fill the review queue. Imported items are
 * drafts with the feed's own excerpt kept aside: staff write the summary in their own
 * words and publish; nothing goes live by itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('feed_url', 500)->unique();
            $table->string('country', 2)->default('UG');
            $table->string('keywords', 500)->nullable(); // only items mentioning one of these; empty = the default list
            $table->boolean('active')->default(true);
            $table->timestamp('last_fetched_at')->nullable();
            $table->unsignedInteger('last_found')->default(0);
            $table->string('last_error', 500)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('news_items', function (Blueprint $table) {
            $table->foreignId('news_source_id')->nullable()->after('claimed_by')->constrained()->nullOnDelete();
            $table->text('import_excerpt')->nullable()->after('news_source_id'); // the feed's words: never published
        });

        NewsFeeds::installDefaults();
    }

    public function down(): void
    {
        Schema::table('news_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('news_source_id');
            $table->dropColumn('import_excerpt');
        });
        Schema::dropIfExists('news_sources');
    }
};
