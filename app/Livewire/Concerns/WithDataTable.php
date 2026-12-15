<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared list behaviour for dashboard tables (T-15): search, sort and page
 * size live in the URL; rows can be selected across pages for bulk actions;
 * CSV export streams the filtered rows (or only the selected ones).
 * The component declares which columns may be sorted (`sortable()`).
 */
trait WithDataTable
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $sort = '';

    #[Url(except: 'asc')]
    public string $dir = 'asc';

    #[Url(as: 'per', except: 25)]
    public int $perPage = 25;

    /** Ids of the selected rows; kept across pages, cleared when the filters change. @var list<int|string> */
    public array $selected = [];

    /** Ids the last action moved to the trash, so the toast's Undo can bring them back. @var list<int> */
    #[Locked]
    public array $undoable = [];

    #[Locked]
    public int $undoUntil = 0;

    /** @return list<string> columns that may be sorted */
    abstract protected function sortable(): array;

    public function sortBy(string $column): void
    {
        abort_unless(in_array($column, $this->sortable(), true), 422);

        if ($this->sort === $column) {
            $this->dir = $this->dir === 'asc' ? 'desc' : 'asc';
        } else {
            [$this->sort, $this->dir] = [$column, 'asc'];
        }
        $this->resetPage();
    }

    /** Header menu: sort by a column in a set direction. */
    public function sortTo(string $column, string $dir): void
    {
        abort_unless(in_array($column, $this->sortable(), true) && in_array($dir, ['asc', 'desc'], true), 422);
        [$this->sort, $this->dir] = [$column, $dir];
        $this->resetPage();
    }

    public function clearSort(): void
    {
        [$this->sort, $this->dir] = ['', 'asc'];
        $this->resetPage();
    }

    /** "Select all that match": every row the filters match, up to 1,000. */
    public function selectMatching(): void
    {
        $this->selected = array_slice(array_map('intval', $this->matchingIds()), 0, 1000);
    }

    /**
     * Ids of every row the filters match. Lists implement matching(); lists that
     * are not a query override this.
     *
     * @return list<int>
     */
    protected function matchingIds(): array
    {
        $query = $this->matching();

        return $query->reorder()->limit(1000)->pluck($query->getModel()->getQualifiedKeyName())->all();
    }

    protected function matching(): Builder
    {
        abort(404);
    }

    /** Confirm an action with a toast; pass the ids moved to the trash to offer Undo for two minutes. */
    protected function toast(string $message, array $trashed = []): void
    {
        $this->undoable = array_values(array_map('intval', $trashed));
        $this->undoUntil = $trashed ? now()->addMinutes(2)->timestamp : 0;
        $this->dispatch('toast', message: $message, undo: $trashed ? $this->getId() : null);
    }

    /** The toast's Undo: restore what the last action moved to the trash. */
    public function undo(): void
    {
        abort_if($this->undoable === [] || now()->timestamp > $this->undoUntil, 410);
        $restored = $this->restoreTrashed($this->undoable);
        $this->undoable = [];
        $this->undoUntil = 0;
        $this->dispatch('toast', message: $restored === 1 ? 'Restored.' : "{$restored} restored.");
    }

    /**
     * Restore records this list just trashed. Each list checks its own permissions.
     *
     * @param  list<int>  $ids
     */
    protected function restoreTrashed(array $ids): int
    {
        return 0;
    }

    public function updatedSearch(): void
    {
        $this->filtersChanged();
    }

    /** Call after any filter changes: back to page one, and forget the selection. */
    protected function filtersChanged(): void
    {
        $this->resetPage();
        $this->selected = [];
    }

    /** Remove the search and every filter. Components with filters extend this. */
    public function clearFilters(): void
    {
        $this->search = '';
        $this->filtersChanged();
    }

    /** Header checkbox: select every row on the page, or clear them if all are selected. */
    public function togglePage(array $ids): void
    {
        $ids = array_map('intval', $ids);
        $chosen = $this->selectedIds();
        $this->selected = array_diff($ids, $chosen) === []
            ? array_values(array_diff($chosen, $ids))
            : array_values(array_unique([...$chosen, ...$ids]));
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    /** @return list<int> */
    protected function selectedIds(): array
    {
        return array_values(array_unique(array_map('intval', array_slice($this->selected, 0, 1000))));
    }

    /**
     * How many rows each value of a column would match, for filter counts.
     *
     * @return array<string, int>
     */
    protected function facet(Builder $query, string $column): array
    {
        return (clone $query)->reorder()->toBase()->selectRaw("{$column} as k, count(*) as n")->groupBy($column)->pluck('n', 'k')
            ->mapWithKeys(fn ($n, $k) => [(string) $k => (int) $n])->all();
    }

    /**
     * Keep only allowed values of a multi-choice filter from the URL.
     *
     * @return list<string>
     */
    protected function allowed(array $values, array $options): array
    {
        return array_values(array_intersect(array_map('strval', $values), array_map('strval', $options)));
    }

    public function updatedPerPage(): void
    {
        $this->perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 25;
        $this->resetPage();
    }

    public function updatedSelected(): void
    {
        $this->selected = $this->selectedIds();
    }

    protected function applySort(Builder $query, string $default = 'id', string $defaultDir = 'desc'): Builder
    {
        $column = in_array($this->sort, $this->sortable(), true) ? $this->sort : $default;
        $dir = $this->sort !== '' ? ($this->dir === 'desc' ? 'desc' : 'asc') : $defaultDir;

        return $query->orderBy($column, $dir)->orderBy($query->getModel()->getQualifiedKeyName(), $dir);
    }

    protected function term(): string
    {
        return trim(mb_substr($this->search, 0, 100));
    }

    /**
     * Stream rows as CSV. Cells that start with = + - @ are prefixed so a
     * spreadsheet does not run them as formulas.
     *
     * @param  array<string, callable>  $columns  heading => fn ($row) => value
     */
    protected function csv(Builder $query, string $name, array $columns): StreamedResponse
    {
        return response()->streamDownload(function () use ($query, $columns) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_keys($columns));
            $query->lazyById(500)->each(function ($row) use ($out, $columns) {
                fputcsv($out, array_map(function ($get) use ($row) {
                    $v = (string) $get($row);

                    return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
                }, $columns));
            });
            fclose($out);
        }, $name.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
