<?php

namespace App\Livewire\Styleguide;

use App\Livewire\Concerns\WithDataTable;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Component;

/**
 * Styleguide demo of the APX UI data components (T-15): the data table frame
 * with view tabs, filters, chips, columns, row height, selection and pager;
 * row menu, quick-view drawer and modal. Static rows; real screens query the
 * database the same way through App\Livewire\Concerns\WithDataTable.
 */
class DataDemo extends Component
{
    use WithDataTable;

    public string $view = 'all';

    /** @var list<string> */
    public array $districts = [];

    public ?int $viewing = null;

    public ?int $confirming = null;

    private const ROWS = [
        1 => ['name' => 'Kilembe copper tailings', 'district' => 'Kasese', 'tonnes' => 1200, 'live' => true],
        2 => ['name' => 'Wolframite concentrate', 'district' => 'Kisoro', 'tonnes' => 18, 'live' => true],
        3 => ['name' => 'Cassiterite, alluvial', 'district' => 'Ntungamo', 'tonnes' => 40, 'live' => false],
        4 => ['name' => 'Vermiculite, graded', 'district' => 'Busia', 'tonnes' => 300, 'live' => true],
        5 => ['name' => 'Beryl crystals, sorted', 'district' => 'Ntungamo', 'tonnes' => 2, 'live' => false],
        6 => ['name' => 'Copper sulphide ore', 'district' => 'Kasese', 'tonnes' => 40, 'live' => true],
    ];

    public function mount(): void
    {
        $this->sort = $this->sort ?: 'name';
    }

    protected function sortable(): array
    {
        return ['name', 'district', 'tonnes'];
    }

    public function updated(string $property): void
    {
        if (in_array(strtok($property, '.'), ['view', 'districts'], true)) {
            $this->filtersChanged();
        }
    }

    public function clearFilters(): void
    {
        [$this->search, $this->districts] = ['', []];
        $this->filtersChanged();
    }

    /** Rows the filters match (the demo is not a database query). */
    protected function matchingIds(): array
    {
        return $this->rowsMatching()->pluck('id')->all();
    }

    private function rowsMatching()
    {
        return collect(self::ROWS)->map(fn ($r, $id) => $r + ['id' => $id])
            ->filter(fn ($r) => $this->search === '' || str_contains(mb_strtolower($r['name'].' '.$r['district']), mb_strtolower($this->search)))
            ->filter(fn ($r) => $this->view === 'all' || $r['live'] === ($this->view === 'live'))
            ->filter(fn ($r) => ! $this->districts || in_array($r['district'], $this->districts, true));
    }

    /** The sort as collection comparisons, with the name last so the order is stable. */
    private function demoSort(): array
    {
        return [...array_map(fn ($s) => fn ($a, $b) => ($s[1] === 'desc' ? -1 : 1) * strnatcasecmp((string) $a[$s[0]], (string) $b[$s[0]]), $this->sortList() ?: [['name', 'asc']]),
            fn ($a, $b) => strnatcasecmp($a['name'], $b['name'])];
    }

    protected function mayExport(): bool
    {
        return true;
    }

    protected function exportName(): string
    {
        return 'sample-listings';
    }

    protected function exportColumns(): array
    {
        return [
            'name' => ['Material', fn ($r) => $r['name']],
            'district' => ['District', fn ($r) => $r['district']],
            'tonnes' => ['Tonnes', fn ($r) => $r['tonnes']],
            'live' => ['Live', fn ($r) => $r['live'] ? 'Yes' : 'No', false],
        ];
    }

    protected function exportRecords(?int $limit = null): iterable
    {
        $rows = $this->rowsMatching()->sortBy($this->demoSort())->values();
        $rows = match ($this->exportRows) {
            'selected' => $rows->whereIn('id', $this->selectedIds()),
            'page' => $rows->forPage($this->getPage(), min($this->perPage, 10)),
            default => $rows,
        };

        return $rows->take($limit ?? config('exports.max'))->values();
    }

    protected function exportCounts(): array
    {
        return [$this->rowsMatching()->count(), $this->rowsMatching()->forPage($this->getPage(), min($this->perPage, 10))->count()];
    }

    /** The demo's rows are not real records: nothing to audit. */
    protected function auditExport($auditor, array $meta): void {}

    public function trashOne(int $id): void
    {
        $this->confirming = null;
        $this->toast((self::ROWS[$id]['name'] ?? 'Row').' moved to the trash (demo).');
    }

    public function render()
    {
        $base = collect(self::ROWS)->map(fn ($r, $id) => $r + ['id' => $id])
            ->filter(fn ($r) => $this->search === '' || str_contains(mb_strtolower($r['name'].' '.$r['district']), mb_strtolower($this->search)))
            ->filter(fn ($r) => $this->view === 'all' || $r['live'] === ($this->view === 'live'));
        $rows = $base->filter(fn ($r) => ! $this->districts || in_array($r['district'], $this->districts, true))
            ->sortBy($this->demoSort())->values();
        $page = $this->getPage();
        $per = min($this->perPage, 10);

        return view('livewire.styleguide.data-demo', [
            'rows' => new LengthAwarePaginator($rows->forPage($page, $per)->values(), $rows->count(), $per, $page),
            'counts' => ['all' => count(self::ROWS), 'live' => collect(self::ROWS)->where('live', true)->count(), 'draft' => collect(self::ROWS)->where('live', false)->count()],
            'facet' => $base->countBy('district')->sortKeys()->all(),
            'viewed' => self::ROWS[$this->viewing] ?? null,
        ]);
    }
}
