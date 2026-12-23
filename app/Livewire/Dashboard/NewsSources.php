<?php

namespace App\Livewire\Dashboard;

use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Support\Auditor;
use App\Support\News\NewsFeeds;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Mineral news → Sources (FR-123): the RSS or Atom feeds whose articles become drafts.
 * news.browse to see them, news.update to add, change, pause, remove or read one now.
 */
class NewsSources extends Component
{
    #[Locked]
    public ?int $editing = null;

    public bool $adding = false;

    public array $form = ['name' => '', 'feed_url' => '', 'country' => 'UG', 'keywords' => '', 'active' => true];

    public function mount(): void
    {
        $this->authorize('news.browse');
    }

    public function add(): void
    {
        $this->authorize('news.update');
        $this->adding = true;
        $this->editing = null;
        $this->form = ['name' => '', 'feed_url' => '', 'country' => 'UG', 'keywords' => '', 'active' => true];
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $this->authorize('news.update');
        $s = NewsSource::findOrFail($id);
        $this->editing = $s->id;
        $this->adding = false;
        $this->form = ['name' => $s->name, 'feed_url' => $s->feed_url, 'country' => $s->country, 'keywords' => (string) $s->keywords, 'active' => $s->active];
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->adding = false;
    }

    public function save(Auditor $auditor): void
    {
        $this->authorize('news.update');
        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:120'],
            'form.feed_url' => ['required', 'url:http,https', 'max:500', Rule::unique('news_sources', 'feed_url')->ignore($this->editing)],
            'form.country' => ['required', Rule::in(array_keys(NewsItem::COUNTRIES))],
            'form.keywords' => ['nullable', 'string', 'max:500'],
            'form.active' => ['boolean'],
        ], ['form.feed_url.unique' => __('This feed is already a source.')], ['form.feed_url' => 'feed address'])['form'];
        $data['keywords'] = trim((string) $data['keywords']) ?: null;

        $source = $this->editing ? NewsSource::findOrFail($this->editing) : new NewsSource;
        $source->fill($data + ['updated_by' => auth()->id()])->save();
        $auditor->record($this->editing ? 'news.source_updated' : 'news.source_added', $source, ['name' => $source->name, 'feed_url' => $source->feed_url, 'active' => $source->active]);
        $this->cancel();
        $this->dispatch('toast', message: __('Source saved.'));
    }

    public function fetch(int $id, NewsFeeds $feeds): void
    {
        $this->authorize('news.update');
        $source = NewsSource::findOrFail($id);
        $result = $feeds->run(true, $source->id)[$source->id] ?? __('The source is paused.');
        $this->dispatch('toast', message: is_int($result) ? trans_choice('{0} No new articles.|{1} :count new draft.|[2,*] :count new drafts.', $result) : __('Could not read it: :error', ['error' => $result]));
        $this->dispatch('news-imported')->to(News::class);
    }

    public function remove(int $id, Auditor $auditor): void
    {
        $this->authorize('news.update');
        $source = NewsSource::findOrFail($id);
        $auditor->record('news.source_removed', null, ['name' => $source->name, 'feed_url' => $source->feed_url]);
        $source->delete(); // its drafts and published items stay, without the link to the source
        $this->cancel();
        $this->dispatch('toast', message: __('Source removed. Items it brought in stay.'));
    }

    public function render()
    {
        return view('livewire.dashboard.news-sources', [
            'sources' => NewsSource::withCount(['items as waiting' => fn ($q) => $q->whereNull('published_at')])->orderByDesc('active')->orderBy('name')->get(),
            'canEdit' => auth()->user()->can('news.update'),
            'on' => (bool) setting('news.feeds_enabled'),
        ]);
    }
}
