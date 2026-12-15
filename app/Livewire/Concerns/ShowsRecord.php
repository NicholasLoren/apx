<?php

namespace App\Livewire\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/** Record pages (prototype v2): tabs in the URL, previous and next in the list, activity. */
trait ShowsRecord
{
    #[Url(except: 'overview')]
    public string $tab = 'overview';

    protected function toast(string $message): void
    {
        $this->dispatch('toast', message: $message);
    }

    /** Keep the tab to one the page offers. */
    protected function pickTab(array $tabs): string
    {
        return $this->tab = array_key_exists($this->tab, $tabs) ? $this->tab : 'overview';
    }

    /**
     * Where the record sits in its list (the list's default order), with the
     * neighbours' ids: [position, total, previous id, next id], or null.
     *
     * @return array{0: int, 1: int, 2: ?int, 3: ?int}|null
     */
    protected function neighbours(?Builder $list, int $id): ?array
    {
        $ids = $list?->limit(5000)->pluck($list->getModel()->getQualifiedKeyName())->map(fn ($i) => (int) $i)->all() ?? [];
        $at = array_search($id, $ids, true);

        return $at === false ? null : [$at + 1, count($ids), $ids[$at - 1] ?? null, $ids[$at + 1] ?? null];
    }

    /** Audit entries about the record (and, for a person, by them). @return Collection<int, AuditLog> */
    protected function activity(Model $record, bool $byThem = false): Collection
    {
        return AuditLog::with('actor:id,name')
            ->where(fn ($q) => $q->where(fn ($s) => $s->where('subject_type', $record->getMorphClass())->where('subject_id', $record->getKey()))
                ->when($byThem, fn ($w) => $w->orWhere('actor_id', $record->getKey())))
            ->latest('id')->limit(20)->get();
    }
}
