<?php

namespace App\Livewire\Dashboard;

use App\Models\ProviderService;
use App\Models\ServicePackage;
use App\Support\Work\ServiceOrders;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Order a package (FR-12) or describe custom work for a quote (FR-70). */
class NewServiceOrder extends Component
{
    #[Url(except: 0)]
    public int $package = 0;

    /** FR-13: a provider's service. */
    #[Url(except: 0)]
    public int $service = 0;

    public string $title = '';

    public string $requirements = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('service-orders.create'), 403);
    }

    public function submit(ServiceOrders $orders)
    {
        $package = $this->package ? ServicePackage::with('service')->find($this->package) : null;
        $provided = $this->service ? ProviderService::with('profile')->find($this->service) : null;
        $order = match (true) {
            (bool) $provided => $orders->orderProviderService(auth()->user(), $provided, $this->requirements),
            (bool) $package => $orders->orderPackage(auth()->user(), $package, $this->requirements),
            default => $orders->orderCustom(auth()->user(), $this->title, $this->requirements),
        };
        session()->flash('toast', "Order {$order->reference} sent. The team replies with a price and date.");

        return $this->redirectRoute('dashboard.service-orders.show', $order, navigate: true);
    }

    public function render()
    {
        return view('livewire.dashboard.new-service-order', [
            'chosen' => $this->package && ! $this->service ? ServicePackage::with('service')->find($this->package) : null,
            'provided' => $this->service ? ProviderService::public()->with('profile')->find($this->service) : null,
        ]);
    }
}
