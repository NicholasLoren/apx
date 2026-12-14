<?php

namespace App\Livewire\Styleguide;

use Livewire\Component;

/**
 * Styleguide demo of the APX UI data components (T-15): sortable table,
 * search, empty state, row menu, quick-view drawer and modal. Static rows;
 * real screens use App\Livewire\Concerns\WithDataTable for URL state and paging.
 */
class DataDemo extends Component
{
    public string $search = '';

    public string $sort = 'name';

    public string $dir = 'asc';

    public ?int $viewing = null;

    public ?int $confirming = null;

    private const ROWS = [
        1 => ['name' => 'Kilembe copper tailings', 'district' => 'Kasese', 'tonnes' => 1200],
        2 => ['name' => 'Wolframite concentrate', 'district' => 'Kisoro', 'tonnes' => 18],
        3 => ['name' => 'Cassiterite, alluvial', 'district' => 'Ntungamo', 'tonnes' => 40],
        4 => ['name' => 'Vermiculite, graded', 'district' => 'Busia', 'tonnes' => 300],
    ];

    public function sortBy(string $column): void
    {
        abort_unless(in_array($column, ['name', 'district', 'tonnes'], true), 422);
        [$this->sort, $this->dir] = [$column, $this->sort === $column && $this->dir === 'asc' ? 'desc' : 'asc'];
    }

    public function render()
    {
        $rows = collect(self::ROWS)
            ->filter(fn ($r) => $this->search === '' || str_contains(mb_strtolower($r['name'].' '.$r['district']), mb_strtolower($this->search)))
            ->sortBy($this->sort, SORT_NATURAL, $this->dir === 'desc');

        return view('livewire.styleguide.data-demo', ['rows' => $rows, 'viewed' => self::ROWS[$this->viewing] ?? null]);
    }
}
