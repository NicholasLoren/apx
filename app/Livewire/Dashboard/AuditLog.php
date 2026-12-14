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

    #[Url(except: '')]
    public string $area = '';

    #[Url(except: '')]
    public string $from = '';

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
        if (in_array($property, ['area', 'from'], true)) {
            $this->resetPage();
        }
    }

    public function export()
    {
        abort_unless(auth()->user()->can('audit.export'), 403);

        return $this->csv($this->query(), 'audit-log', [
            'ID' => fn ($e) => $e->id,
            'When (UTC)' => fn ($e) => $e->created_at->toDateTimeString(),
            'Who' => fn ($e) => $e->actor?->email ?? 'System',
            'Action' => fn ($e) => $e->action,
            'Subject' => fn ($e) => $e->subject_type ? class_basename($e->subject_type).' #'.$e->subject_id : '',
            'Details' => fn ($e) => $e->meta ? json_encode($e->meta) : '',
            'IP' => fn ($e) => $e->ip,
        ]);
    }

    private function query(): Builder
    {
        $term = $this->term();

        return Entry::query()->with('actor:id,name,email')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('action', 'like', "%{$term}%")
                ->orWhereHas('actor', fn ($a) => $a->withTrashed()->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))))
            ->when($this->area !== '', fn ($q) => $q->where('action', 'like', str_replace(['%', '_'], ['\%', '\_'], $this->area).'.%'))
            ->when(strtotime($this->from) !== false && $this->from !== '', fn ($q) => $q->where('created_at', '>=', $this->from));
    }

    public function render()
    {
        $areas = Entry::query()->selectRaw("distinct substr(action, 1, instr(action, '.') - 1) as area")->pluck('area')->filter()->sort()->values();

        return view('livewire.dashboard.audit-log', [
            'rows' => $this->applySort($this->query(), 'id')->paginate($this->perPage),
            'areas' => $areas,
            'viewed' => $this->viewing ? Entry::with('actor')->find($this->viewing) : null,
            'canExport' => auth()->user()->can('audit.export'),
        ]);
    }
}
