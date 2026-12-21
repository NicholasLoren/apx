<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\ListOption;
use App\Support\Auditor;
use App\Support\Lists\Lists;
use App\Support\Settings\Catalogue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Settings → Dropdown lists: rename, reorder, add, hide and remove the values
 * of the editable dropdowns (App\Support\Lists\Lists). Anyone who sees the
 * settings can look; changing needs settings.lists. A value records use can
 * be hidden (it leaves the dropdowns, old records keep it) but not removed.
 */
class ListEditor extends Component
{
    /** The open list; each has its own page (/dashboard/settings/lists/{list}). */
    #[Locked]
    public string $list = 'mineral-groups';

    /** Names being edited, by row id; saved on blur. */
    public array $names = [];

    public string $newName = '';

    public string $newSlug = '';

    public function mount(string $list = 'mineral-groups'): void
    {
        abort_unless(Lists::exists($list), 404);
        abort_unless(Lists::visibleTo(auth()->user()), 403);
        $this->list = $list;
        $this->loadNames();
    }

    public function updatedNames($value, $id, Auditor $auditor): void
    {
        $this->authorizeEdit();
        $row = $this->row((int) $id);
        $this->validate(["names.$id" => $this->nameRules($row)], [], ["names.$id" => 'name']);

        $from = $row->name;
        $to = trim((string) $value);
        if ($from !== $to) {
            $row->update(['name' => $to]);
            $auditor->record('list.renamed', null, ['title' => $this->title().': '.$to, 'list' => $this->list, 'changes' => ['name' => ['from' => $from, 'to' => $to]]]);
            $this->dispatch('toast', message: __('Renamed to “').Str::limit($to, 60).'”.');
        }
        $this->names[$id] = $to;
    }

    public function add(Auditor $auditor): void
    {
        $this->authorizeEdit();
        $typed = Lists::typedSlug($this->list);
        $this->validate([
            'newName' => $this->nameRules(),
            'newSlug' => $typed ? ['required', 'string', 'max:20', 'regex:/^[\pL\pN][\pL\pN .\/-]*$/u', Rule::unique('list_options', 'slug')->where('list', $this->list)] : [],
        ], ['newSlug.regex' => __('Use letters, numbers, spaces, dots, dashes or slashes.'), 'newSlug.unique' => __('That short form is in the list already.')], ['newName' => $typed ? 'label' : 'name', 'newSlug' => __('short form')]);

        $name = trim($this->newName);
        $slug = $typed ? trim($this->newSlug) : $this->uniqueSlug($name);
        $sort = (int) Lists::query($this->list)->max('sort') + 1;
        $model = Lists::LISTS[$this->list][2];
        $model ? $model::create(['slug' => $slug, 'name' => $name, 'sort' => $sort])
            : ListOption::create(['list' => $this->list, 'slug' => $slug, 'name' => $name, 'sort' => $sort]);

        $auditor->record('list.added', null, ['title' => $this->title().': '.$name, 'list' => $this->list, 'slug' => $slug]);
        $this->reset('newName', 'newSlug');
        $this->loadNames();
        $this->dispatch('toast', message: __('Added “').Str::limit($name, 60).'”.');
    }

    /** Move a value up (-1) or down (1). */
    public function move(int $id, int $by): void
    {
        $this->authorizeEdit();
        $ids = Lists::query($this->list)->pluck('id')->all();
        $at = array_search($id, $ids, true);
        abort_if($at === false, 404);
        $to = max(0, min(count($ids) - 1, $at + ($by < 0 ? -1 : 1)));
        if ($to === $at) {
            return;
        }
        [$ids[$at], $ids[$to]] = [$ids[$to], $ids[$at]];

        DB::transaction(function () use ($ids) {
            foreach ($ids as $sort => $rowId) {
                Lists::query($this->list)->whereKey($rowId)->first()?->update(['sort' => $sort]);
            }
        });
        app(Auditor::class)->record('list.reordered', null, ['title' => $this->title(), 'list' => $this->list]);
    }

    public function toggleHidden(int $id, Auditor $auditor): void
    {
        $this->authorizeEdit();
        $row = $this->row($id);
        if (! $row->hidden && $this->list !== 'reasons' && Lists::query($this->list)->where('hidden', false)->count() <= 1) {
            $this->dispatch('toast', message: __('Keep at least one value showing in the dropdown.'));

            return;
        }
        $row->update(['hidden' => ! $row->hidden]);
        $auditor->record($row->hidden ? 'list.hidden' : 'list.shown', null, ['title' => $this->title().': '.$row->name, 'list' => $this->list]);
        $this->dispatch('toast', message: $row->hidden ? '“'.Str::limit($row->name, 60).__('” no longer shows in the dropdown.') : '“'.Str::limit($row->name, 60).__('” shows in the dropdown again.'));
    }

    public function remove(int $id, Auditor $auditor): void
    {
        $this->authorizeEdit();
        $row = $this->row($id);
        if ((Lists::usage($this->list)[$row->id] ?? 0) > 0) {
            $this->dispatch('toast', message: __('Records use “').Str::limit($row->name, 60).__('”. Hide it instead.'));

            return;
        }
        if ($this->list !== 'reasons' && Lists::query($this->list)->where('hidden', false)->whereKeyNot($row->id)->doesntExist()) {
            $this->dispatch('toast', message: __('Keep at least one value showing in the dropdown.'));

            return;
        }
        $auditor->record('list.removed', null, ['title' => $this->title().': '.$row->name, 'list' => $this->list, 'slug' => $row->slug]);
        $row->delete();
        $this->loadNames();
        $this->dispatch('toast', message: __('Removed “').Str::limit($row->name, 60).'”.');
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.dashboard.list-editor', [
            'rows' => Lists::query($this->list)->get(),
            'usage' => Lists::usage($this->list),
            'info' => Lists::LISTS[$this->list],
            'typed' => Lists::typedSlug($this->list),
            'canEdit' => $user->can(Permission::SettingsLists->value),
            'groups' => Arr::only(Catalogue::GROUPS, Settings::visibleGroups($user)),
        ]);
    }

    private function authorizeEdit(): void
    {
        abort_unless(auth()->user()->can(Permission::SettingsLists->value) && Lists::exists($this->list), 403);
    }

    private function row(int $id): Model
    {
        return Lists::query($this->list)->findOrFail($id);
    }

    private function title(): string
    {
        return Lists::LISTS[$this->list][0];
    }

    private function loadNames(): void
    {
        $this->names = Lists::query($this->list)->pluck('name', 'id')->map(fn ($n) => (string) $n)->all();
    }

    private function nameRules(?Model $except = null): array
    {
        $unique = Rule::unique(Lists::query($this->list)->getModel()->getTable(), 'name')->ignore($except?->id);
        if (! Lists::LISTS[$this->list][2]) {
            $unique->where('list', $this->list);
        }

        return ['required', 'string', 'max:'.($this->list === 'reasons' ? 255 : 100), $unique];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 36, '') ?: 'value';
        $slug = $base;
        for ($i = 2; Lists::query($this->list)->where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
