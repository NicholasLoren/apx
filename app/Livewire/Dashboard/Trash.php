<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\WithDataTable;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Listing;
use App\Models\User;
use App\Support\Auditor;
use App\Support\PersonalData;
use App\Support\UserAdmin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Trash (D-10). Deleted records stay restorable for `privacy.trash_days`,
 * then the daily prune erases them. Restoring needs `{type}.restore`;
 * deleting forever early needs `{type}.forceDelete`. A user deleted forever
 * is erased like a self-deletion (T-33).
 */
class Trash extends Component
{
    use WithDataTable;

    /** type => [model, permission resource, label] */
    private const TYPES = [
        'users' => [User::class, 'Users'],
        'consultations' => [Consultation::class, 'Consultations'],
        'listings' => [Listing::class, 'Listings'],
    ];

    /** Column that names the owner, for `own`-scope grants. */
    private const OWNER = ['users' => 'id', 'consultations' => 'user_id', 'listings' => 'owner_id'];

    #[Url(except: '')]
    public string $type = '';

    /** Only items erased within 7 days. */
    #[Url(except: false)]
    public bool $soon = false;

    /** Item open in the quick view (of the current type). */
    #[Url(as: 'item', except: null)]
    public ?int $viewing = null;

    public function mount(): void
    {
        abort_if($this->types() === [], 403);
        if (! isset($this->types()[$this->type])) {
            $this->type = array_key_first($this->types());
        }
    }

    public function updatedType(): void
    {
        abort_unless(isset($this->types()[$this->type]), 403);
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
        return $this->scoped($this->type);
    }

    /** Trashed records of a type the user may restore, with the search and filter applied. */
    private function scoped(string $type): Builder
    {
        $user = auth()->user();
        $term = $this->term();

        return self::TYPES[$type][0]::onlyTrashed()
            ->when($user->grant("{$type}.restore")?->value === 'own', fn ($q) => $q->where(self::OWNER[$type], $user->id))
            ->when($term !== '', fn ($q) => $q->where($type === 'listings' ? 'title' : 'name', 'like', "%{$term}%"))
            ->when($this->soon, fn ($q) => $q->where('deleted_at', '<=', now()->subDays(config('privacy.trash_days') - 7)));
    }

    protected function sortable(): array
    {
        return ['deleted_at'];
    }

    public function restoreSelected(Auditor $auditor): void
    {
        $ids = $this->selectedIds();
        foreach ($ids as $id) {
            $this->restore($this->type, $id, $auditor);
        }
        $this->selected = [];
        $this->toast((count($ids) === 1 ? '1 item' : count($ids).' items').' restored.');
    }

    public function forceDeleteSelected(PersonalData $data, Auditor $auditor): void
    {
        abort_unless(auth()->user()->can("{$this->type}.forceDelete"), 403);
        $ids = $this->selectedIds();
        foreach ($ids as $id) {
            $this->forceDelete($this->type, $id, $data, $auditor);
        }
        $this->selected = [];
        $this->toast((count($ids) === 1 ? '1 item' : count($ids).' items').' deleted for good.');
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
        $this->toast("{$title} deleted for good.");
    }

    private function singular(string $type): string
    {
        return rtrim($type, 's');
    }

    public function title(Model $record): string
    {
        return match (true) {
            $record instanceof User => $record->name,
            $record instanceof Listing => "Listing \"{$record->title}\"",
            default => "Consultation #{$record->getKey()} from {$record->name}",
        };
    }

    public function render()
    {
        $types = $this->types();
        $rows = $this->applySort($this->scoped($this->type), 'deleted_at')->paginate($this->perPage);

        // Who moved each item to the trash, from the audit log.
        $model = self::TYPES[$this->type][0];
        $by = AuditLog::with('actor:id,name')->where('subject_type', (new $model)->getMorphClass())
            ->whereIn('subject_id', $rows->pluck('id'))->where('action', $this->singular($this->type).'.trashed')
            ->latest('id')->get()->unique('subject_id')->mapWithKeys(fn ($e) => [$e->subject_id => $e->actor?->name ?? 'System']);

        $viewed = $this->viewing ? $model::onlyTrashed()->find($this->viewing) : null;

        return view('livewire.dashboard.trash', [
            'types' => array_map(fn ($t) => $t[1], $types),
            'counts' => array_map(fn ($type) => $this->scoped($type)->count(), array_combine(array_keys($types), array_keys($types))),
            'rows' => $rows,
            'by' => $by,
            // The id comes from the URL: only show an item the user may restore.
            'viewed' => $viewed && auth()->user()->mayOn("{$this->type}.restore", $viewed, self::OWNER[$this->type]) ? $viewed : null,
            'days' => config('privacy.trash_days'),
            'canForce' => auth()->user()->can("{$this->type}.forceDelete"),
        ]);
    }
}
