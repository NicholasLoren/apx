<?php

namespace App\Livewire\Dashboard;

use App\Models\Export;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

/** "My exports" (T-15): the person's background exports, while they are kept. */
class Exports extends Component
{
    public function remove(int $id): void
    {
        $export = Export::where('user_id', auth()->id())->findOrFail($id);
        if ($export->path) {
            Storage::disk('local')->delete($export->path);
        }
        $export->delete();
        $this->dispatch('toast', message: __('Export deleted.'));
    }

    public function render()
    {
        $exports = Export::where('user_id', auth()->id())->latest('id')->limit(50)->get();

        return view('livewire.dashboard.exports', [
            'exports' => $exports,
            'working' => $exports->contains(fn ($e) => in_array($e->status, ['queued', 'running'], true)),
        ]);
    }
}
