<?php

namespace App\Jobs;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Export;
use App\Notifications\ExportReady;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use RuntimeException;
use Throwable;

/**
 * Builds a big list export in the background (T-15). The list is rebuilt from
 * the saved state as the person who asked, so it holds only what they may see,
 * and their export permission is checked again first. The file goes to the
 * private disk for the days set in Settings → Exports; they get an email with a link.
 */
class RunExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public Export $export) {}

    public function handle(): void
    {
        $export = $this->export;
        $user = $export->user;
        $export->update(['status' => 'running']);
        // A sync queue runs this inside someone's request: put their sign-in back afterwards.
        $before = Auth::user();

        try {
            Auth::setUser($user);
            $list = $this->rebuild($export);
            if (! (fn () => $this->mayExport())->call($list)) {
                throw new RuntimeException('No longer allowed to export this list.');
            }

            $path = 'exports/'.Str::uuid().'.'.$export->format;
            Storage::disk('local')->makeDirectory('exports');
            $rows = (fn () => $this->writeExport(Storage::disk('local')->path($path)))->call($list);

            $export->update([
                'status' => 'ready', 'rows' => $rows, 'path' => $path,
                'finished_at' => now(), 'expires_at' => now()->addDays((int) setting('exports.keep_days')),
            ]);
            $user->notify(new ExportReady($export));
        } finally {
            Auth::forgetGuards();
            if ($before) {
                Auth::setUser($before);
            }
        }
    }

    public function failed(?Throwable $e): void
    {
        $this->export->update(['status' => 'failed', 'finished_at' => now(), 'error' => Str::limit($e?->getMessage() ?? 'Failed', 250)]);
        Log::warning('Background export failed', ['export' => $this->export->id, 'error' => $e?->getMessage()]);
    }

    /** A fresh list component with the saved filters, search, sort and column choice. */
    private function rebuild(Export $export): Component
    {
        $class = $export->component;
        if (! is_subclass_of($class, Component::class) || ! in_array(WithDataTable::class, class_uses_recursive($class), true)) {
            throw new RuntimeException('Not a list that can be exported.');
        }
        $list = app($class);
        foreach ($export->state as $key => $value) {
            if (property_exists($list, $key)) {
                $list->{$key} = $value;
            }
        }

        return $list;
    }
}
