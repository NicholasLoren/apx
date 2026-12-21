<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Jobs\RunBackup;
use App\Models\Backup;
use App\Support\Auditor;
use App\Support\Backup\Backups as BackupService;
use Livewire\Component;

/** Dashboard → Backups (NFR-07): the runs, what is wrong with the set-up, and "Back up now". */
class Backups extends Component
{
    public function backUpNow(Auditor $auditor): void
    {
        $this->authorize(Permission::SystemBackups->value);

        if (Backup::where('status', 'running')->where('created_at', '>', now()->subHours(3))->exists()) {
            $this->dispatch('toast', message: __('A backup is already running.'));

            return;
        }
        $auditor->record('backup.started');
        RunBackup::dispatch(auth()->user());
        $this->dispatch('toast', message: __('Backup started. It shows here when it is done.'));
    }

    public function render()
    {
        $this->authorize(Permission::SystemBackups->value);
        $backups = Backup::with('user:id,name')->latest('id')->limit(60)->get();

        return view('livewire.dashboard.backups', [
            'backups' => $backups,
            'problems' => BackupService::problems(),
            'running' => $backups->contains('status', 'running'),
            'canDownload' => auth()->user()->can(Permission::SystemBackupsDownload->value),
        ]);
    }
}
