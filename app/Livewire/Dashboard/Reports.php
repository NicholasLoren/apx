<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Support\Reports\Reports as Builder;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Dashboard → Reports (FR-124). Period and range live in the URL; money figures need finance.view. */
class Reports extends Component
{
    #[Url(except: 'month')]
    public string $grain = 'month';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::ReportsView->value), 403);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public static function range(string $from, string $to): array
    {
        $tz = setting('formats.timezone');
        $t = rescue(fn () => CarbonImmutable::createFromFormat('!Y-m-d', $to, $tz), null, false) ?: CarbonImmutable::now($tz);
        $f = rescue(fn () => CarbonImmutable::createFromFormat('!Y-m-d', $from, $tz), null, false) ?: $t->subMonths(11)->startOfMonth();
        if ($f->gt($t)) {
            [$f, $t] = [$t, $f];
        }

        return [$f->max($t->subYears(10)), $t];
    }

    public function render(Builder $reports)
    {
        [$from, $to] = self::range($this->from, $this->to);
        $money = auth()->user()->can(Permission::FinanceView->value);

        return view('livewire.dashboard.reports', [
            'report' => $reports->build($this->grain, $from, $to, $money),
            'money' => $money, 'rangeFrom' => $from, 'rangeTo' => $to,
        ]);
    }
}
