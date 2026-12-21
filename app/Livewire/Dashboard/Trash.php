<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\WithDataTable;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Listing;
use App\Models\Page;
use App\Models\User;
use App\Support\Auditor;
use App\Support\PersonalData;
use App\Support\UserAdmin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Trash (D-10). Deleted records stay restorable for `privacy.trash_days`,
 * then the daily prune erases them. Restoring needs `{type}.restore`;
 * deleting forever early needs `{type}.forceDelete`. A user deleted forever
 * is erased like a self-deletion (T-33).
 *
 * The "All" view (the default) lists every kind together. Its rows are keyed
 * `id * 10 + kind` (KINDS), so selection, the quick view and the row keys keep
 * working with whole numbers; a single-kind view keys rows by their id.
 */
class Trash extends Component
{
    use WithDataTable;

    /** type => [model, permission resource, label] */
    private const TYPES = [
        'users' => [User::class, 'Users'],
        'consultations' => [Consultation::class, 'Consultations'],
        'listings' => [Listing::class, 'Listings'],
        'pages' => [Page::class, 'Help articles'],
    ];

    /** Kind digit in an "All" row key. */
    private const KINDS = ['users' => 1, 'consultations' => 2, 'listings' => 3, 'pages' => 4];

    /** Column that names the owner, for `own`-scope grants. */
    private const OWNER = ['users' => 'id', 'consultations' => 'user_id', 'listings' => 'owner_id', 'pages' => 'updated_by'];

    #[Url(except: 'all')]
    public string $type = 'all';

    /** Only items erased within 7 days. */
    #[Url(except: false)]
    public bool $soon = false;

    /** Item open in the quick view (of the current type). */
    #[Url(as: 'item', except: null)]
    public ?int $viewing = null;

    public function mount(): void
    {
        abort_if($this->types() === [], 403);
        if ($this->type !== 'all' && ! isset($this->types()[$this->type])) {
            $this->type = 'all';
        }
    }

    public function updatedType(): void
    {
        abort_unless($this->type === 'all' || isset($this->types()[$this->type]), 403);
        $this->viewing = null;
        $this->filtersChanged();
    }

    public function updatedSoon(): void
    {
        $this->filtersChanged();
    }

    public function clearFilters(): void
    {
        [$this->search, $this->soon] = ['', false];
        $this->filtersChanged();
    }

    protected function matching(): Builder
    {
        abort_if($this->type === 'all', 404); // the All view is a union: see matchingIds()

        return $this->scoped($this->type);
    }

    /** Row keys of everything the view and filters match (for "Select all that match"). */
    protected function matchingIds(): array
    {
        if ($this->type !== 'all') {
            return $this->scoped($this->type)->reorder()->limit(1000)->pluck('id')->all();
        }

        return $this->everything()->orderByDesc('deleted_at')->limit(1000)->get()
            ->map(fn ($r) => $this->key($r->kind, $r->id))->all();
    }

    /** Every kind the user may restore, as one query of (kind, id, deleted_at). */
    private function everything(): QueryBuilder
    {
        $parts = array_map(fn ($type) => $this->scoped($type)->toBase()->select(DB::raw($this->pdoQuote($type).' as kind'), 'id', 'deleted_at'), array_keys($this->types()));
        $union = array_shift($parts);
        foreach ($parts as $part) {
            $union->unionAll($part);
        }

        return DB::query()->fromSub($union, 'trash');
    }

    private function pdoQuote(string $type): string
    {
        return DB::getPdo()->quote($type);
    }

    /** The row key for a record: its id, or id and kind in the All view. */
    private function key(string $type, int $id): int
    {
        return $this->type === 'all' ? $id * 10 + self::KINDS[$type] : $id;
    }

    /** @return array{0: string, 1: int} the kind and id behind a row key */
    private function ref(int $key): array
    {
        if ($this->type !== 'all') {
            return [$this->type, $key];
        }
        $type = array_search($key % 10, self::KINDS, true);
        abort_if($type === false, 404);

        return [$type, intdiv($key, 10)];
    }

    /** Trashed records of a type the user may restore, with the search and filter applied. */
    private function scoped(string $type): Builder
    {
        $user = auth()->user();
        $term = $this->term();

        return self::TYPES[$type][0]::onlyTrashed()
            ->when($user->grant("{$type}.restore")?->value === 'own', fn ($q) => $q->where(self::OWNER[$type], $user->id))
            ->when($term !== '', fn ($q) => $q->where(in_array($type, ['listings', 'pages'], true) ? 'title' : 'name', 'like', "%{$term}%"))
            ->when($this->soon, fn ($q) => $q->where('deleted_at', '<=', now()->subDays(config('privacy.trash_days') - 7)));
    }

    protected function sortable(): array
    {
        return ['deleted_at'];
    }

    public function restoreSelected(Auditor $auditor): void
    {
        $ids = $this->selectedIds();
        foreach ($ids as $key) {
            $this->restore(...[...$this->ref($key), $auditor]);
        }
        $this->selected = [];
        $this->toast((count($ids) === 1 ? __('1 item') : count($ids).' items').' restored.');
    }

    public function forceDeleteSelected(PersonalData $data, Auditor $auditor): void
    {
        $ids = $this->selectedIds();
        // Check every kind first, so a refusal stops the whole batch before anything is deleted.
        foreach ($ids as $key) {
            abort_unless(auth()->user()->can($this->ref($key)[0].'.forceDelete'), 403);
        }
        foreach ($ids as $key) {
            $this->forceDelete(...[...$this->ref($key), $data, $auditor]);
        }
        $this->selected = [];
        $this->toast((count($ids) === 1 ? __('1 item') : count($ids).' items').__(' deleted for good.'));
    }

    /** Types the user may restore. */
    private function types(): array
    {
        return array_filter(self::TYPES, fn ($t, $key) => auth()->user()->grant("{$key}.restore") !== null, ARRAY_FILTER_USE_BOTH);
    }

    private function find(string $type, int $id): Model
    {
        abort_unless(isset($this->types()[$type]), 403);
        $record = self::TYPES[$type][0]::onlyTrashed()->findOrFail($id);
        abort_unless(auth()->user()->mayOn("{$type}.restore", $record, self::OWNER[$type]), 403);
        if ($record instanceof User) {
            abort_unless(UserAdmin::mayManage(auth()->user(), $record), 403);
        }

        return $record;
    }

    public function restore(string $type, int $id, Auditor $auditor): void
    {
        $record = $this->find($type, $id);
        $record->restore();
        $auditor->record("{$this->singular($type)}.restored", $record);
        $this->viewing = null;
        $this->toast($this->title($record).' restored.');
    }

    public function forceDelete(string $type, int $id, PersonalData $data, Auditor $auditor): void
    {
        $record = $this->find($type, $id);
        abort_unless(auth()->user()->can("{$type}.forceDelete"), 403);
        $title = $this->title($record);

        if ($record instanceof User) {
            $data->erase($record, 'deleted_from_trash');
        } else {
            $auditor->record("{$this->singular($type)}.deleted_forever", meta: ['id' => $record->getKey()]);
            $record->forceDelete();
        }
        $this->viewing = null;
        $this->toast(__(':title deleted for good.', ['title' => $title]));
    }

    private function singular(string $type): string
    {
        return rtrim($type, 's');
    }

    public function title(Model $record): string
    {
        return match (true) {
            $record instanceof User => $record->name,
            $record instanceof Listing => __('Listing ":title"', ['title' => $record->title]),
            $record instanceof Page => __('Help article ":title"', ['title' => $record->title]),
            default => __('Consultation #:id from :name', ['id' => $record->getKey(), 'name' => $record->name]),
        };
    }

    public function render()
    {
        $types = $this->types();
        $user = auth()->user();

        if ($this->type === 'all') {
            $dir = $this->sortList()[0][1] ?? 'desc';
            $rows = $this->everything()->orderBy('deleted_at', $dir)->orderBy('id', $dir)->paginate($this->perPage);
            $records = collect($rows->items())->groupBy('kind')
                ->map(fn ($group, $type) => self::TYPES[$type][0]::onlyTrashed()->whereIn('id', $group->pluck('id'))->get()->keyBy('id'));
            $rows->setCollection(collect($rows->items())
                ->map(fn ($r) => isset($records[$r->kind][$r->id]) ? $this->item($r->kind, $records[$r->kind][$r->id]) : null)->filter()->values());
        } else {
            $rows = $this->applySort($this->scoped($this->type), 'deleted_at')->paginate($this->perPage);
            $rows->setCollection($rows->getCollection()->map(fn ($record) => $this->item($this->type, $record)));
        }

        // Who moved each item to the trash, from the audit log.
        $by = [];
        foreach ($rows->getCollection()->groupBy('kind') as $type => $items) {
            $names = AuditLog::with('actor:id,name')->where('subject_type', (new (self::TYPES[$type][0]))->getMorphClass())
                ->whereIn('subject_id', $items->pluck('record.id'))->where('action', $this->singular($type).'.trashed')
                ->latest('id')->get()->unique('subject_id')->mapWithKeys(fn ($e) => [$e->subject_id => $e->actor?->name ?? __('System')]);
            foreach ($items as $item) {
                $by[$item['key']] = $names[$item['record']->id] ?? null;
            }
        }

        $viewed = null;
        if ($this->viewing) {
            [$type, $id] = $this->ref($this->viewing);
            $record = isset($types[$type]) ? self::TYPES[$type][0]::onlyTrashed()->find($id) : null;
            // The id comes from the URL: only show an item the user may restore.
            $viewed = $record && $user->mayOn("{$type}.restore", $record, self::OWNER[$type]) ? $this->item($type, $record) : null;
        }

        $counts = array_map(fn ($type) => $this->scoped($type)->count(), array_combine(array_keys($types), array_keys($types)));

        return view('livewire.dashboard.trash', [
            'types' => ['all' => __('All')] + array_map(fn ($t) => $t[1], $types),
            'counts' => ['all' => array_sum($counts)] + $counts,
            'rows' => $rows,
            'by' => $by,
            'viewed' => $viewed,
            'days' => config('privacy.trash_days'),
            // In the All view, Delete forever shows only to someone who may do it to every kind listed.
            'canForce' => collect($this->type === 'all' ? array_keys($types) : [$this->type])->every(fn ($t) => $user->can("{$t}.forceDelete")),
            'mayForce' => fn (string $type) => $user->can("{$type}.forceDelete"),
        ]);
    }

    /** @return array{key: int, kind: string, record: Model, title: string} */
    private function item(string $type, Model $record): array
    {
        return ['key' => $this->key($type, $record->getKey()), 'kind' => $type, 'record' => $record, 'title' => $this->title($record)];
    }
}
