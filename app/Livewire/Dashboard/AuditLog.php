<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\WithDataTable;
use App\Models\AuditLog as Entry;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Audit log (NFR-06): read-only, filterable, exportable. Needs `audit.browse`. */
class AuditLog extends Component
{
    use WithDataTable;

    /** @var list<string> action areas, such as listing or user */
    #[Url(as: 'area', except: [])]
    public array $areas = [];

    #[Url(except: '')]
    public string $from = '';

    /** View tab: everything, or only what this person did. */
    #[Url(except: '')]
    public string $who = '';

    #[Url(as: 'entry', except: null)]
    public ?int $viewing = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('audit.browse'), 403);
    }

    protected function sortable(): array
    {
        return ['created_at', 'action'];
    }

    public function updated(string $property): void
    {
        if (in_array(strtok($property, '.'), ['areas', 'from', 'who'], true)) {
            $this->filtersChanged();
        }
    }

    public function clearFilters(): void
    {
        [$this->search, $this->areas, $this->from] = ['', [], ''];
        $this->filtersChanged();
    }

    public function export()
    {
        abort_unless(auth()->user()->can('audit.export'), 403);

        return $this->csv($this->query()->when($this->selectedIds(), fn ($q, $ids) => $q->whereKey($ids)), 'audit-log', [
            'ID' => fn ($e) => $e->id,
            'When (UTC)' => fn ($e) => $e->created_at->toDateTimeString(),
            'Who' => fn ($e) => $e->actor?->email ?? 'System',
            'Action' => fn ($e) => $e->action,
            'Subject' => fn ($e) => $e->subject_type ? class_basename($e->subject_type).' #'.$e->subject_id : '',
            'Details' => fn ($e) => $e->meta ? json_encode($e->meta) : '',
            'IP' => fn ($e) => $e->ip,
        ]);
    }

    protected function matching(): Builder
    {
        return $this->query();
    }

    private function query(?string $except = null): Builder
    {
        $term = $this->term();
        $areas = array_values(array_filter($this->areas, fn ($a) => preg_match('/^[a-z_]+$/', (string) $a)));

        return Entry::query()->with('actor:id,name,email')
            ->when($this->who === 'mine', fn ($q) => $q->where('actor_id', auth()->id()))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('action', 'like', "%{$term}%")
                ->orWhereHas('actor', fn ($a) => $a->withTrashed()->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))))
            ->when($except !== 'areas' && $areas, fn ($q) => $q->where(fn ($w) => collect($areas)->each(fn ($a) => $w->orWhere('action', 'like', $a.'.%'))))
            ->when(strtotime($this->from) !== false && $this->from !== '', fn ($q) => $q->where('created_at', '>=', $this->from));
    }

    public function render()
    {
        $counts = $this->query('areas')->reorder()->toBase()->selectRaw("substr(action, 1, instr(action, '.') - 1) as area, count(*) as n")
            ->groupBy('area')->pluck('n', 'area');
        $all = Entry::query()->selectRaw("distinct substr(action, 1, instr(action, '.') - 1) as area")->pluck('area')->filter()->sort()->values();

        return view('livewire.dashboard.audit-log', [
            'rows' => $this->applySort($this->query(), 'id')->paginate($this->perPage),
            'areaFacet' => $all->map(fn ($a) => [$a, ucfirst(str_replace('_', ' ', $a)), (int) ($counts[$a] ?? 0)])->all(),
            'viewed' => $this->viewing ? Entry::with('actor')->find($this->viewing) : null,
            'canExport' => auth()->user()->can('audit.export'),
            'counts' => ['' => Entry::count(), 'mine' => Entry::where('actor_id', auth()->id())->count()],
        ]);
    }
}
