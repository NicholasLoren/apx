<?php

namespace App\Console\Commands;

use App\Support\Locations\Reconciler;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('apx:locations:reconcile')]
#[Description('Apply district regions, retire duplicated counties and add districts the package lacks and fill district centres (T-23, D-13, FR-23)')]
class ReconcileLocations extends Command
{
    public function handle(Reconciler $reconciler): int
    {
        $done = $reconciler->run();

        $this->components->twoColumnDetail('District regions set', (string) $done['regions']);
        $this->components->twoColumnDetail('Duplicated counties retired', (string) $done['retired']);
        $this->components->twoColumnDetail('Districts created', (string) $done['districts']);
        $this->components->twoColumnDetail('Counties moved to new districts', (string) $done['moved']);
        $this->components->twoColumnDetail('District centres filled', (string) $done['centres']);

        return self::SUCCESS;
    }
}
