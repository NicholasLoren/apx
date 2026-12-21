<?php

namespace App\Livewire\Concerns;

use App\Jobs\RunExport;
use App\Models\Export;
use App\Support\Auditor;
use App\Support\Format;
use App\Support\Xlsx;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Shared list behaviour for dashboard tables (T-15): search, sort and page
 * size live in the URL; rows can be selected across pages for bulk actions;
 * Export opens a dialog: rows, columns, CSV or Excel (see openExport()).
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

    /** Columns to sort by after the first, as "column:dir,column:dir" (shift-click a heading). */
    #[Url(except: '')]
    public string $then = '';

    /** Sort by at most this many columns. */
    public const SORT_MAX = 3;

    #[Url(as: 'per')] // always in the URL: the default comes from Settings and can change
    public int $perPage = 25;

    /** Rows per page start at the number set in Settings → General; ?per= in the URL wins. */
    public function mountWithDataTable(): void
    {
        if (! request()->has('per')) {
            $this->perPage = (int) setting('general.per_page', 25);
        }
    }

    /** Ids of the selected rows; kept across pages, cleared when the filters change. @var list<int|string> */
    public array $selected = [];

    /** Ids the last action moved to the trash, so the toast's Undo can bring them back. @var list<int> */
    #[Locked]
    public array $undoable = [];

    #[Locked]
    public int $undoUntil = 0;

    /** @return list<string> columns that may be sorted */
    abstract protected function sortable(): array;

    /**
     * Click a heading: sort by it alone, or flip its direction if it is the only sort.
     * Shift-click (`$add`): add it to the sort, then flip it, then take it out.
     */
    public function sortBy(string $column, bool $add = false): void
    {
        abort_unless(in_array($column, $this->sortable(), true), 422);
        $list = $this->sortList();
        $at = array_search($column, array_column($list, 0), true);

        if ($add && $list) {
            if ($at === false) {
                $list[] = [$column, 'asc'];
            } elseif ($list[$at][1] === 'asc') {
                $list[$at][1] = 'desc';
            } else {
                array_splice($list, $at, 1);
            }
        } else {
            $list = [[$column, $at === 0 && count($list) === 1 && $list[0][1] === 'asc' ? 'desc' : 'asc']];
        }
        $this->setSorts($list);
    }

    /** Header menu: sort by a column alone, in a set direction. */
    public function sortTo(string $column, string $dir): void
    {
        abort_unless(in_array($column, $this->sortable(), true) && in_array($dir, ['asc', 'desc'], true), 422);
        $this->setSorts([[$column, $dir]]);
    }

    /** Header menu: take one column out of a sort by several. */
    public function unsortBy(string $column): void
    {
        $this->setSorts(array_filter($this->sortList(), fn ($s) => $s[0] !== $column));
    }

    public function clearSort(): void
    {
        $this->setSorts([]);
    }

    /**
     * The sort in force: the first column (`sort`, `dir`), then the others (`then`).
     * Unknown columns and repeats from the URL are dropped.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function sortList(): array
    {
        $allowed = $this->sortable();
        if (! in_array($this->sort, $allowed, true)) {
            return [];
        }
        $list = [[$this->sort, $this->dir === 'desc' ? 'desc' : 'asc']];
        foreach (array_filter(explode(',', $this->then)) as $part) {
            [$column, $dir] = array_pad(explode(':', $part, 2), 2, 'asc');
            if (in_array($column, $allowed, true) && ! in_array($column, array_column($list, 0), true)) {
                $list[] = [$column, $dir === 'desc' ? 'desc' : 'asc'];
            }
        }

        return array_slice($list, 0, self::SORT_MAX);
    }

    /** @param  array<array{0: string, 1: string}>  $list */
    private function setSorts(array $list): void
    {
        $list = array_slice(array_values($list), 0, self::SORT_MAX);
        [$this->sort, $this->dir] = $list[0] ?? ['', 'asc'];
        $this->then = implode(',', array_map(fn ($s) => $s[0].':'.$s[1], array_slice($list, 1)));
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
        $this->undoUntil = $trashed ? now()->addMinutes((int) setting('general.undo_minutes', 2))->timestamp : 0;
        $this->dispatch('toast', message: $message, undo: $trashed ? $this->getId() : null, until: $trashed ? $this->undoUntil : null);
    }

    /** The toast's Undo: restore what the last action moved to the trash. */
    public function undo(): void
    {
        abort_if($this->undoable === [] || now()->timestamp > $this->undoUntil, 410);
        $restored = $this->restoreTrashed($this->undoable);
        $this->undoable = [];
        $this->undoUntil = 0;
        $this->dispatch('toast', message: $restored === 1 ? __('Restored.') : __(':restored restored.', ['restored' => $restored]));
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
        $this->perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : (int) setting('general.per_page', 25);
        $this->resetPage();
    }

    public function updatedSelected(): void
    {
        $this->selected = $this->selectedIds();
    }

    protected function applySort(Builder $query, string $default = 'id', string $defaultDir = 'desc'): Builder
    {
        $list = $this->sortList() ?: [[$default, $defaultDir]];
        foreach ($list as [$column, $dir]) {
            $query->orderBy($column, $dir);
        }

        return $query->orderBy($query->getModel()->getQualifiedKeyName(), $list[0][1]);
    }

    protected function term(): string
    {
        return trim(mb_substr($this->search, 0, 100));
    }

    /**
     * The export dialog (prototype v2): which rows (selected, all that match,
     * this page), which columns (those visible on this device, or all), and
     * CSV or Excel. Lists say who may export and what a row holds:
     * mayExport(), exportName() and exportColumns(). Every export is audited.
     */
    public ?bool $exporting = null;

    public string $exportRows = 'all';

    public string $exportCols = 'visible';

    public string $exportFormat = 'csv';

    /** Whether the format has been set from Settings yet; after that the person's choice stays. */
    public bool $exportFormatChosen = false;

    /** Columns hidden on this device when the dialog opened. @var list<string> */
    public array $exportHidden = [];

    /** The permission an export of this list needs (an `own` grant is enough). Empty: no export. */
    protected function exportPermission(): string
    {
        return '';
    }

    protected function mayExport(): bool
    {
        $key = $this->exportPermission();

        return $key !== '' && auth()->user()?->grant($key) !== null;
    }

    protected function exportName(): string
    {
        return 'export';
    }

    /**
     * What a row holds, in order: key => [heading, fn ($row) => value, on screen].
     * Keys that match a column's data-col follow the Columns menu; set "on screen"
     * to false for fields only "All columns" includes.
     *
     * @return array<string, array{0: string, 1: callable, 2?: bool}>
     */
    protected function exportColumns(): array
    {
        return [];
    }

    /** The rows "All that match" exports, in the list's order. */
    protected function exportQuery(): Builder
    {
        return $this->matching();
    }

    /** @param  list<string>  $hidden  columns hidden on this device */
    public function openExport(array $hidden = []): void
    {
        abort_unless($this->mayExport(), 403);
        $this->exportHidden = array_values(array_intersect(array_map('strval', $hidden), array_keys($this->exportColumns())));
        $this->exportRows = $this->selectedIds() ? 'selected' : 'all';
        if (! $this->exportFormatChosen) {
            $this->exportFormat = setting('exports.format', 'csv'); // first time on this page
            $this->exportFormatChosen = true;
        }
        $this->exporting = true;
    }

    public function export(Auditor $auditor)
    {
        abort_unless($this->mayExport(), 403);
        $this->validate([
            'exportRows' => ['required', 'in:selected,all,page'],
            'exportCols' => ['required', 'in:visible,all'],
            'exportFormat' => ['required', 'in:csv,xlsx'],
        ]);
        abort_if($this->exportRows === 'selected' && ! $this->selectedIds(), 422);

        $meta = [
            'title' => ucfirst($this->exportName()).', '.$this->exportRowLabel().', '.strtoupper($this->exportFormat),
            'list' => $this->exportName(), 'rows' => $this->exportRows, 'columns' => array_keys($this->chosenExportColumns()), 'format' => $this->exportFormat,
        ];
        $this->exporting = null;

        if ($this->exportRows === 'all' && $this->exportCounts()[0] > config('exports.now')) {
            $this->queueExport($auditor, $meta);

            return null;
        }

        $this->auditExport($auditor, $meta);
        $file = $this->exportName().(setting('exports.date_in_name') ? '-'.now(setting('formats.timezone'))->format('Y-m-d') : '').'.'.$this->exportFormat;
        $path = tempnam(sys_get_temp_dir(), 'apx-export');
        $this->writeExport($path);

        return response()->download($path, $file, ['Content-Type' => $this->exportFormat === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8'])->deleteFileAfterSend();
    }

    /**
     * Write the chosen rows and columns to a file, as CSV (with a byte-order mark
     * so Excel reads UTF-8, and cells starting = + - @ prefixed so they are not run
     * as formulas) or Excel (text cells only). Protected, so the browser cannot
     * call it; RunExport calls it for background exports.
     *
     * @return int rows written
     */
    protected function writeExport(string $path): int
    {
        $columns = array_values($this->chosenExportColumns());
        $count = 0;
        $rows = collect()->lazy()->concat($this->exportRecords())
            ->map(function ($row) use ($columns, &$count) {
                $count++;

                return array_map(fn ($c) => (string) ($c[1])($row), $columns);
            });
        $headings = array_column($columns, 0);

        if ($this->exportFormat === 'xlsx') {
            rename(Xlsx::write($headings, $rows, ucfirst($this->exportName()), $this->exportHeading()), $path);

            return $count;
        }

        $out = fopen($path, 'w');
        fwrite($out, "\u{FEFF}");
        fputcsv($out, $headings);
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row));
        }
        fclose($out);

        return $count;
    }

    /** A big export: keep what the list looks like now, and let a queued job build the file. */
    private function queueExport(Auditor $auditor, array $meta): void
    {
        $export = Export::create([
            'user_id' => auth()->id(),
            'component' => static::class,
            'name' => $this->exportName(),
            'permission' => $this->exportPermission(),
            'format' => $this->exportFormat,
            'state' => collect($this->all())
                ->except(['selected', 'undoable', 'undoUntil', 'exporting', 'paginators'])
                ->filter(fn ($v) => $v === null || is_scalar($v) || is_array($v))->all(),
        ]);
        $rows = min($this->exportCounts()[0], config('exports.max'));
        $this->auditExport($auditor, $meta + ['background' => $export->id]);
        RunExport::dispatch($export);
        $this->dispatch('toast', message: __('Preparing your export of ').Format::number($rows)
            .__(' rows. It will be under My exports, and we will email you when it is ready.'));
    }

    /**
     * What the dialog shows: the row counts, the columns and a preview.
     * Null when the person may not export this list.
     */
    public function exportDialog(): ?array
    {
        if (! $this->mayExport()) {
            return null;
        }
        if (! $this->exporting) {
            return ['open' => false];
        }
        $all = $this->exportColumns();
        $columns = $this->chosenExportColumns();
        $preview = collect($this->exportRecords(3))
            ->map(fn ($row) => array_map(fn ($c) => (string) ($c[1])($row), array_values($columns)))->all();
        [$matching, $page] = $this->exportCounts();

        return [
            'open' => true,
            'selected' => count($this->selectedIds()),
            'all' => min($matching, config('exports.max')),
            'page' => $page,
            'visible' => count($this->chosenExportColumns('visible')),
            'columns' => count($all),
            'headings' => array_column($columns, 0),
            'preview' => $preview,
            'max' => config('exports.max'),
            'background' => $this->exportRows === 'all' && $matching > config('exports.now'),
        ];
    }

    /** @return array<string, array{0: string, 1: callable, 2?: bool}> */
    private function chosenExportColumns(?string $which = null): array
    {
        $all = $this->exportColumns();

        return ($which ?? $this->exportCols) === 'all' ? $all
            : array_filter($all, fn ($c, $k) => ($c[2] ?? true) && ! in_array($k, $this->exportHidden, true), ARRAY_FILTER_USE_BOTH);
    }

    /** The chosen rows, in the list's order: all of them, or the first few for the preview. */
    protected function exportRecords(?int $limit = null): iterable
    {
        $query = $this->exportRowsQuery();

        return $limit ? $query->limit($limit)->get() : $query->lazy(500)->take(config('exports.max'));
    }

    /** @return array{0: int, 1: int} rows that match, rows on this page */
    protected function exportCounts(): array
    {
        return [$this->exportQuery()->count(), (clone $this->exportQuery())->forPage($this->getPage(), $this->perPage)->count()];
    }

    protected function auditExport(Auditor $auditor, array $meta): void
    {
        $auditor->record('export.created', null, $meta);
    }

    private function exportRowsQuery(): Builder
    {
        $query = $this->exportQuery();
        $key = $query->getModel()->getQualifiedKeyName();

        return match ($this->exportRows) {
            'selected' => $query->whereKey($this->selectedIds()),
            'page' => $query->whereIn($key, (clone $query)->forPage($this->getPage(), $this->perPage)->pluck($key)->all()),
            default => $query,
        };
    }

    /**
     * Lines above the table in a spreadsheet (Settings → Exports): organisation, list,
     * who exported it and when, and a note. CSV files stay plain.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function exportHeading(): array
    {
        if (! setting('exports.heading')) {
            return [];
        }

        return array_values(array_filter([
            [setting('exports.organisation') ?: config('app.name'), 'title'],
            [ucfirst(str_replace('-', ' ', $this->exportName())).': '.$this->exportRowLabel(), 'plain'],
            [__('Exported by ').auth()->user()?->name.' on '.now()->apxDateTime().' '.Format::zone(), 'note'],
            setting('exports.note') ? [setting('exports.note'), 'note'] : null,
        ]));
    }

    private function exportRowLabel(): string
    {
        return match ($this->exportRows) {
            'selected' => count($this->selectedIds()).' selected',
            'page' => 'page '.$this->getPage(),
            default => __('all that match'),
        };
    }
}
