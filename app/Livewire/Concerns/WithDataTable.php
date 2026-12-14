<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared list behaviour for dashboard tables (T-15): search, sort and page
 * size live in the URL; CSV export streams the filtered rows.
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

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 25;
        $this->resetPage();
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
