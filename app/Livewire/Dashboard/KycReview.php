<?php

namespace App\Livewire\Dashboard;

use App\Enums\KycStatus;
use App\Enums\Permission;
use App\Models\KycCheck;
use App\Support\Identity\Kyc;
use App\Support\Strings\Translatable;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Dashboard → KYC checks (FR-112): the queue, each check with its files, and the decision. Needs kyc.decide to decide. */
class KycReview extends Component
{
    #[Translatable]
    public const QUEUES = ['pending' => 'To check', 'more_info' => 'Waiting for them', 'verified' => 'Verified', 'rejected' => 'Rejected', 'expired' => 'Expired or replaced'];

    #[Url(except: 'pending')]
    public string $show = 'pending';

    #[Url(except: 0)]
    public int $check = 0;

    public string $reason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('kyc.browse'), 403);
    }

    public function select(int $id): void
    {
        $this->check = $id;
        $this->reset('reason');
        $this->resetErrorBag();
    }

    public function decide(Kyc $kyc, string $outcome): void
    {
        $this->resetErrorBag();
        $kyc->decide(auth()->user(), KycCheck::findOrFail($this->check), $outcome, $this->reason);
        $this->reset('reason');
        $this->dispatch('toast', message: __('Decided. They have been told.'));
    }

    public function render()
    {
        $show = array_key_exists($this->show, self::QUEUES) ? $this->show : 'pending';

        return view('livewire.dashboard.kyc-review', [
            'show' => $show,
            'items' => KycCheck::where('status', $show)->with('user:id,name,email')->orderBy('submitted_at', $show === 'pending' ? 'asc' : 'desc')->limit(200)->get(),
            'counts' => collect(self::QUEUES)->map(fn ($l, $k) => KycCheck::where('status', $k)->count())->all(),
            'current' => $this->check ? KycCheck::with('user', 'files', 'decider:id,name')->find($this->check) : null,
            'mayDecide' => auth()->user()->can(Permission::KycDecide->value),
            'pending' => KycStatus::Pending,
        ]);
    }
}
