<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An RSS or Atom feed whose items enter the news review queue as drafts (FR-123). */
class NewsSource extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'last_fetched_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(NewsItem::class);
    }

    /** @return list<string> lower-case words an item must mention, from the source or the default list; "*" takes every item */
    public function keywordList(): array
    {
        $raw = filled($this->keywords) ? $this->keywords : (string) setting('news.keywords');
        if (trim($raw) === '*') {
            return []; // every item: the feed is already a search on the topic
        }

        return array_values(array_filter(array_map(fn ($k) => mb_strtolower(trim($k)), explode(',', $raw))));
    }
}
