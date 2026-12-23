<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\Mineral;
use App\Models\NewsItem;
use App\Support\Auditor;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard → Mineral news (FR-123). Items are written here as drafts (the
 * review queue) and appear on /news only when someone with `news.publish`
 * publishes them. news.create adds, news.update edits, news.delete removes.
 * Articles from the news sources (NewsFeeds) arrive here as drafts with the feed's
 * excerpt kept aside; the summary must be written in our own words before publishing.
 */
class News extends Component
{
    /** review (drafts) or published. */
    #[Url(except: 'review')]
    public string $show = 'review';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** The item open in the editor; null while adding one. */
    #[Url(as: 'item', except: null)]
    #[Locked]
    public ?int $editing = null;

    #[Locked]
    public bool $creating = false;

    /** @var array{title: string, summary: string, country: string, source_name: string, source_url: string, source_date: string, discovery: bool, claimed_by: string, minerals: list<string>} */
    public array $form = [];

    public function mount(): void
    {
        $this->authorize('news.browse');
        if (! in_array($this->show, ['review', 'published'], true)) {
            $this->show = 'review';
        }
        if ($this->editing && ! NewsItem::whereKey($this->editing)->exists()) {
            $this->editing = null;
        }
        $this->loadForm();
    }

    /** A source was read from the panel: the queue redraws with the new drafts. */
    #[On('news-imported')]
    public function imported(): void {}

    public function open(int $id): void
    {
        $this->authorize('news.view');
        $this->editing = NewsItem::findOrFail($id)->id;
        $this->creating = false;
        $this->resetValidation();
        $this->loadForm();
    }

    public function create(): void
    {
        $this->authorize('news.create');
        $this->editing = null;
        $this->creating = true;
        $this->resetValidation();
        $this->loadForm();
    }

    public function close(): void
    {
        $this->editing = null;
        $this->creating = false;
        $this->resetValidation();
    }

    /** Save as a draft, or keep a published item published with its changes. */
    public function save(Auditor $auditor): void
    {
        $item = $this->creating ? new NewsItem : $this->item();
        $this->authorize($this->creating ? 'news.create' : 'news.update');
        $data = $this->validated($this->creating ? null : $item->id);

        $item->fill([
            'title' => $data['title'],
            'summary' => $data['summary'],
            'country' => $data['country'],
            'source_name' => $data['source_name'],
            'source_url' => $data['source_url'],
            'source_date' => $data['source_date'],
            'claimed_by' => $data['discovery'] ? trim($data['claimed_by']) : null,
            'updated_by' => auth()->id(),
        ]);
        if ($this->creating) {
            $item->created_by = auth()->id();
        }
        $changed = array_keys($item->getDirty());
        $item->save();
        $sync = $item->minerals()->sync(array_map('intval', $data['minerals']));
        if ($sync['attached'] || $sync['detached']) {
            $changed[] = 'minerals';
        }

        $auditor->record($this->creating ? 'news.created' : 'news.updated', $item, ['title' => $item->title, 'fields' => array_values(array_diff($changed, ['updated_by', 'created_by']))]);
        $message = $this->creating ? __('Draft saved. It waits for review.') : ($item->isPublished() ? __('Changes are live.') : __('Draft saved.'));
        $this->creating = false;
        $this->editing = $item->id;
        $this->loadForm();
        $this->dispatch('toast', message: $message);
    }

    /** Approve an item: it shows on /news from now on. */
    public function publish(Auditor $auditor): void
    {
        $this->authorize(Permission::NewsPublish->value);
        $this->authorize('news.update');
        $this->save($auditor); // what is published is what is on screen
        $item = $this->item();
        $item->update(['published_at' => now(), 'published_by' => auth()->id()]);
        $auditor->record('news.published', $item, ['title' => $item->title]);
        $this->dispatch('toast', message: __('Published on the news page.'));
    }

    public function unpublish(Auditor $auditor): void
    {
        $this->authorize(Permission::NewsPublish->value);
        $item = $this->item();
        $item->update(['published_at' => null, 'published_by' => null, 'updated_by' => auth()->id()]);
        $auditor->record('news.unpublished', $item, ['title' => $item->title]);
        $this->dispatch('toast', message: __('Taken off the news page. It is a draft again.'));
    }

    public function delete(Auditor $auditor): void
    {
        $this->authorize('news.delete');
        $item = $this->item();
        $auditor->record('news.deleted', null, ['title' => $item->title, 'source_url' => $item->source_url]);
        $item->delete();
        $this->close();
        $this->dispatch('toast', message: __('News item removed.'));
    }

    public function render()
    {
        $user = auth()->user();
        $item = $this->editing ? NewsItem::with(['author:id,name', 'publisher:id,name', 'source:id,name'])->find($this->editing) : null;

        return view('livewire.dashboard.news', [
            'items' => NewsItem::query()
                ->when($this->show === 'published', fn ($q) => $q->published()->latest('published_at'), fn ($q) => $q->whereNull('published_at')->latest('id'))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('source_name', 'like', '%'.$this->search.'%')))
                ->limit(200)->get(['id', 'title', 'country', 'source_date', 'published_at', 'news_source_id', 'summary']),
            'counts' => ['review' => NewsItem::whereNull('published_at')->count(), 'published' => NewsItem::published()->count()],
            'item' => $item,
            'minerals' => Mineral::orderBy('sort')->orderBy('name')->pluck('name', 'id')->all(),
            'can' => ['create' => $user->can('news.create'), 'update' => $user->can('news.update'), 'delete' => $user->can('news.delete'),
                'publish' => $user->can(Permission::NewsPublish->value) && $user->can('news.update')],
        ]);
    }

    private function item(): NewsItem
    {
        return NewsItem::findOrFail($this->editing);
    }

    private function validated(?int $ignore): array
    {
        $this->form['title'] = trim($this->form['title']);
        $this->form['summary'] = trim($this->form['summary']);

        $excerpt = $ignore ? NewsItem::whereKey($ignore)->value('import_excerpt') : null;

        return $this->validate([
            'form.title' => ['required', 'string', 'min:10', 'max:160'],
            'form.summary' => ['required', 'string', 'min:40', 'max:1000', function ($attribute, $value, $fail) use ($excerpt) {
                if ($excerpt && self::copies($value, $excerpt)) {
                    $fail(__('This repeats the article\'s own words. Write the summary in your own words.'));
                }
            }],
            'form.country' => ['required', Rule::in(array_keys(NewsItem::COUNTRIES))],
            'form.source_name' => ['required', 'string', 'max:120'],
            'form.source_url' => ['required', 'url:http,https', 'max:500', Rule::unique('news_items', 'source_url')->ignore($ignore)],
            'form.source_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.now(setting('formats.timezone'))->toDateString()],
            'form.discovery' => ['boolean'],
            'form.claimed_by' => ['nullable', 'required_if_accepted:form.discovery', 'string', 'max:160'],
            'form.minerals' => ['array', 'max:20'],
            'form.minerals.*' => ['integer', Rule::exists('minerals', 'id')],
        ], [
            'form.summary.min' => __('Write a summary of at least 40 characters, in your own words.'),
            'form.claimed_by.required_if_accepted' => __('Say who claims the discovery, for example the company or the ministry.'),
            'form.source_url.unique' => __('There is a news item for this article already.'),
            'form.source_url.url' => 'Enter the full address of the article, starting with https://.',
            'form.source_date.before_or_equal' => __('The date cannot be in the future.'),
        ], ['form.title' => 'headline', 'form.summary' => 'summary', 'form.country' => 'country', 'form.source_name' => 'source',
            'form.source_url' => 'link', 'form.source_date' => 'date', 'form.minerals.*' => 'mineral'])['form'];
    }

    /** True when a summary is mostly the feed's own wording: a run of 12 words taken from it, or the whole of it. */
    public static function copies(string $summary, string $excerpt): bool
    {
        $words = fn ($t) => preg_split('/\W+/u', mb_strtolower($t), -1, PREG_SPLIT_NO_EMPTY);
        $mine = $words($summary);
        $theirs = ' '.implode(' ', $words($excerpt)).' ';
        if (count($mine) < 12) {
            return str_contains($theirs, ' '.implode(' ', $mine).' ');
        }
        for ($i = 0; $i + 12 <= count($mine); $i++) {
            if (str_contains($theirs, ' '.implode(' ', array_slice($mine, $i, 12)).' ')) {
                return true;
            }
        }

        return false;
    }

    private function loadForm(): void
    {
        $item = $this->editing ? NewsItem::with('minerals:id')->find($this->editing) : null;
        $this->form = [
            'title' => $item->title ?? '',
            'summary' => $item->summary ?? '',
            'country' => $item->country ?? 'UG',
            'source_name' => $item->source_name ?? '',
            'source_url' => $item->source_url ?? '',
            'source_date' => $item?->source_date?->toDateString() ?? now(setting('formats.timezone'))->toDateString(),
            'discovery' => $item?->claimed_by !== null,
            'claimed_by' => $item->claimed_by ?? '',
            'minerals' => $item ? $item->minerals->pluck('id')->map(fn ($id) => (string) $id)->all() : [],
        ];
    }
}
