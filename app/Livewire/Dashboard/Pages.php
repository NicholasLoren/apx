<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\Page;
use App\Support\Auditor;
use App\Support\Content\Markdown;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard → Pages and Help (FR-122, FR-03): About, the standards statement,
 * the legal notices and Help Center articles, written in Markdown with a
 * preview. On a live page, saving keeps the changes as a draft; someone with
 * `pages.publish` puts them on the site. Help articles can be added
 * (`pages.create`), taken off the site and moved to the trash (`pages.delete`).
 */
class Pages extends Component
{
    /** The page being edited, by slug; empty while adding an article. */
    #[Url(as: 'page', except: '')]
    public string $slug = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Locked]
    public bool $creating = false;

    /** write | preview */
    public string $tab = 'write';

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(): void
    {
        $this->authorize('pages.browse');

        if (! $this->creating && ! Page::where('slug', $this->slug)->exists()) {
            $this->slug = (string) Page::orderByRaw("kind = 'help'")->orderBy('sort')->value('slug');
        }
        $this->loadForm();
    }

    public function updatedSlug(): void
    {
        $this->authorize('pages.browse');
        $this->creating = false;
        $this->tab = 'write';
        $this->resetValidation();
        $this->loadForm();
    }

    public function create(): void
    {
        $this->authorize('pages.create');
        $this->creating = true;
        $this->slug = '';
        $this->tab = 'write';
        $this->resetValidation();
        $this->loadForm();
    }

    public function cancelCreate(): void
    {
        $this->creating = false;
        $this->mount();
    }

    /** Save: a new article is created off the site; a live page keeps the changes as a draft. */
    public function save(Auditor $auditor): void
    {
        if ($this->creating) {
            $this->authorize('pages.create');
            $data = $this->validated(new Page(['kind' => 'help']));
            $page = Page::create([
                ...$data,
                'kind' => 'help',
                'slug' => $this->uniqueSlug($data['title']),
                'sort' => (int) Page::where('kind', 'help')->where('section', $data['section'])->max('sort') + 1,
                'updated_by' => auth()->id(),
            ]);
            $auditor->record('page.created', $page, ['title' => $page->title]);
            $this->creating = false;
            $this->slug = $page->slug;
            $this->loadForm();
            $this->dispatch('toast', message: __('Article saved. It is not on the site until it is published.'));

            return;
        }

        $this->authorize('pages.update');
        $page = $this->page();
        $data = $this->validated($page);

        if (! $page->isPublished()) {
            $page->update([...$data, 'updated_by' => auth()->id()]);
            $message = $page->wasChanged() ? __('Saved. It is not on the site until it is published.') : __('No changes to save.');
        } else {
            $draft = $data == $page->live() ? null : $data;
            $changed = $draft != $page->draft;
            $page->update(['draft' => $draft, 'updated_by' => auth()->id()]);
            $message = ! $changed ? __('No changes to save.') : ($draft ? __('Draft saved. Visitors still see the published version.') : __('Draft cleared: it matched the published version.'));
        }

        if ($page->wasChanged()) {
            $auditor->record('page.saved', $page, ['title' => $page->title]);
        }
        $this->loadForm();
        $this->dispatch('toast', message: $message);
    }

    /** Put the form on the site now. */
    public function publish(Auditor $auditor): void
    {
        $this->authorize(Permission::PagesPublish->value);
        $page = $this->page();
        $data = $this->validated($page);
        $before = $page->live();

        $page->update([...$data, 'draft' => null, 'published_at' => now(), 'updated_by' => auth()->id()]);
        $changes = collect($data)->filter(fn ($v, $k) => $v != $before[$k])->keys()->all();
        $auditor->record('page.published', $page, ['title' => $page->title, 'changed' => $changes]);

        $this->loadForm();
        $this->dispatch('toast', message: $page->title.__(' is published.'));
    }

    public function discardDraft(Auditor $auditor): void
    {
        $this->authorize('pages.update');
        $page = $this->page();
        abort_unless($page->hasDraft(), 404);

        $page->update(['draft' => null, 'updated_by' => auth()->id()]);
        $auditor->record('page.draft_discarded', $page, ['title' => $page->title]);
        $this->resetValidation();
        $this->loadForm();
        $this->dispatch('toast', message: __('Draft discarded. The form shows the published version again.'));
    }

    /** Take a Help article off the site. Site and legal pages always stay published. */
    public function unpublish(Auditor $auditor): void
    {
        $this->authorize(Permission::PagesPublish->value);
        $page = $this->page();
        abort_if($page->isSystem(), 403);

        $page->update(['published_at' => null, 'updated_by' => auth()->id()]);
        $auditor->record('page.unpublished', $page, ['title' => $page->title]);
        $this->loadForm();
        $this->dispatch('toast', message: $page->title.__(' is off the site. It is kept here as a draft.'));
    }

    /** Move a Help article up or down within its topic. */
    public function move(int $by, Auditor $auditor): void
    {
        $this->authorize('pages.update');
        $page = $this->page();
        abort_if($page->isSystem(), 403);
        $ids = $this->siblings($page);
        $at = array_search($page->id, $ids, true);
        $to = $at + ($by < 0 ? -1 : 1);
        if (! isset($ids[$to])) {
            return;
        }
        [$ids[$at], $ids[$to]] = [$ids[$to], $ids[$at]];
        foreach ($ids as $sort => $id) {
            Page::whereKey($id)->update(['sort' => $sort]);
        }
        $auditor->record('page.reordered', $page, ['title' => $page->title]);
    }

    public function delete(Auditor $auditor): void
    {
        $this->authorize('pages.delete');
        $page = $this->page();
        abort_if($page->isSystem(), 403);

        $page->delete();
        $auditor->record('page.trashed', $page, ['title' => $page->title]);
        $this->slug = '';
        $this->mount();
        $this->dispatch('toast', message: $page->title.__(' moved to the trash.'));
    }

    public function render()
    {
        $user = auth()->user();
        $page = $this->creating ? null : Page::with('editor:id,name')->where('slug', $this->slug)->first();
        $pages = Page::query()
            ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
            ->orderBy('sort')->orderBy('title')
            ->get(['id', 'slug', 'kind', 'section', 'title', 'draft', 'published_at']);

        return view('livewire.dashboard.pages', [
            'groups' => [
                'Site pages' => $pages->where('kind', 'page'),
                'Legal' => $pages->where('kind', 'legal'),
                ...collect(Page::SECTIONS)->mapWithKeys(fn ($name, $key) => ['Help: '.$name => $pages->where('kind', 'help')->where('section', $key)])->all(),
            ],
            'count' => $pages->count(),
            'page' => $page,
            'position' => $page && ! $page->isSystem() ? [array_search($page->id, $ids = $this->siblings($page), true), count($ids)] : null,
            'preview' => $this->tab === 'preview' ? Markdown::render((string) ($this->form['body'] ?? '')) : null,
            'placeholders' => Markdown::placeholders(),
            'can' => [
                'update' => $user->can('pages.update'), 'create' => $user->can('pages.create'),
                'delete' => $user->can('pages.delete'), 'publish' => $user->can(Permission::PagesPublish->value),
            ],
        ]);
    }

    private function page(): Page
    {
        return Page::where('slug', $this->slug)->firstOrFail();
    }

    /** @return list<int> Help articles in the same topic, in order. */
    private function siblings(Page $page): array
    {
        return Page::where('kind', 'help')->where('section', $page->section)->orderBy('sort')->orderBy('title')->pluck('id')->all();
    }

    private function loadForm(): void
    {
        $page = $this->creating ? null : Page::where('slug', $this->slug)->first();
        $this->form = $page ? $page->working() : ['title' => '', 'summary' => '', 'section' => array_key_first(Page::SECTIONS), 'body' => '', 'under_review' => false];
    }

    /** The form, checked, in the shape a draft holds. */
    private function validated(Page $page): array
    {
        $help = $page->kind === 'help';
        $data = $this->validate([
            'form.title' => ['required', 'string', 'max:150'],
            'form.summary' => ['required', 'string', 'max:300'],
            'form.section' => [$help ? 'required' : 'nullable', Rule::in(array_keys(Page::SECTIONS))],
            'form.body' => ['required', 'string', 'max:100000'],
            'form.under_review' => ['boolean'],
        ], [
            'form.summary.required' => __('Write a sentence or two: it shows under the title and in search results.'),
            'form.body.required' => __('Write the text of the page.'),
        ], ['form.title' => 'title', 'form.section' => 'topic', 'form.body' => 'text'])['form'];

        return [
            'title' => trim($data['title']),
            'summary' => trim($data['summary']),
            'section' => $help ? $data['section'] : null,
            'body' => rtrim(str_replace("\r\n", "\n", $data['body'])),
            'under_review' => $page->kind === 'legal' && (bool) ($data['under_review'] ?? false),
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 90, '') ?: 'article';
        $slug = $base;
        for ($i = 2; Page::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
