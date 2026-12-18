<?php

namespace App\Livewire\Exchange;

use App\Models\Listing;
use App\Support\Exchange\Orders;
use App\Support\Format;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Buy now" on an offer (FR-73, stages 1 and 2): the buyer picks a quantity
 * within the seller's limits, the payment method and handover, proposes a
 * price where the seller allows it, and places the order. The order page
 * opens with its chat.
 */
class StartOrder extends Component
{
    #[Locked]
    public int $listingId;

    public string $quantity = '';

    public string $price = '';

    public string $paymentMethod = '';

    public string $handover = '';

    public string $inspectionDays = '3';

    public string $note = '';

    public function mount(Listing $listing): void
    {
        $this->listingId = $listing->id;
        [$min] = $listing->orderLimits();
        $this->quantity = $min > 0 ? rtrim(rtrim(sprintf('%.3f', $min), '0'), '.') : '';
        $this->paymentMethod = (string) ($listing->payment_methods[0] ?? '');
        $this->handover = (string) ($listing->fulfilment[0] ?? '');
        $this->inspectionDays = in_array('inspection', $listing->fulfilment ?? [], true) ? '3' : '0';
    }

    public function place(Orders $orders)
    {
        $user = auth()->user();
        if (! $user) {
            return redirect()->guest(route('login'));
        }
        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }
        $this->authorize('orders.create');

        $order = $orders->start($user, Listing::findOrFail($this->listingId), [
            'quantity' => $this->quantity, 'price' => $this->price, 'payment_method' => $this->paymentMethod,
            'handover' => $this->handover, 'inspection_days' => $this->inspectionDays,
        ], $this->note);

        session()->flash('toast', "Order {$order->reference} placed. The seller has been told; agree the terms with them in the chat.");

        return $this->redirectRoute('dashboard.orders.show', $order, navigate: false);
    }

    public function render()
    {
        $listing = Listing::findOrFail($this->listingId);
        $decimals = Listing::CURRENCIES[$listing->currency ?: setting('formats.currency')] ?? 2;
        $unitPrice = $listing->price_minor !== null && ! $listing->negotiable ? $listing->price_minor / (10 ** $decimals)
            : (is_numeric($this->price) ? (float) $this->price : null);

        return view('livewire.exchange.start-order', [
            'listing' => $listing,
            'limits' => $listing->orderLimits(),
            'priceFixed' => $listing->price_minor !== null && ! $listing->negotiable,
            'total' => $unitPrice !== null && is_numeric($this->quantity)
                ? Format::money((int) round($unitPrice * (float) $this->quantity * (10 ** $decimals)), $listing->currency ?: setting('formats.currency')) : null,
            'own' => auth()->id() === $listing->owner_id,
        ]);
    }
}
