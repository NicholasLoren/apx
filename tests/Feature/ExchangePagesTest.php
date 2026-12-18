<?php

use App\Enums\Role;
use App\Livewire\Exchange\Offers;
use Livewire\Livewire;

test('the buy view lists offers taking orders, with their terms and the seller\'s record', function () {
    $offer = exchangeOffer();
    $paused = exchangeOffer(attrs: ['title' => 'Paused cassiterite lot']);
    $paused->forceFill(['paused_at' => now()])->save();
    $noTerms = exchangeOffer(attrs: ['title' => 'Tin ore without terms', 'payment_methods' => null]);

    $this->get(route('exchange.index'))->assertOk()
        ->assertSee('P2P exchange')
        ->assertSee($offer->title)->assertSee('$2,900')->assertSee('100 t available')->assertSee('Order 5 t to 40 t')
        ->assertSee('Bank transfer')->assertSee('orders completed')
        ->assertDontSee('Paused cassiterite lot')->assertDontSee('Tin ore without terms');
});

test('the buy view filters by category, mineral and payment method in the URL', function () {
    exchangeOffer();

    Livewire::test(Offers::class)->set('mineral', 'copper')->assertSee('Copper sulphide ore')
        ->set('sort', 'price-desc')->assertSee('Copper sulphide ore')
        ->set('payment', 'letter-of-credit')->assertSee('No offers match')
        ->call('clear')->set('category', 'equipment')->assertSee('No offers match');
    // Query parameters stick for later tests in the same case, so this one goes last.
    Livewire::withQueryParams(['category' => 'ore', 'mineral' => 'gold'])->test(Offers::class)->assertSee('No offers match');
});

test('the sell view tells each visitor how to start', function () {
    $this->get(route('exchange.sell'))->assertOk()->assertSee('How selling works')->assertSee('Create an account');
    $this->actingAs(userWithRole(Role::Client))->get(route('exchange.sell'))->assertSee('Ask for the Lister role');
    $this->actingAs(userWithRole(Role::Lister))->get(route('exchange.sell'))->assertSee('Post an offer');
});

test('the offer page shows the order form, and the header links to the exchange', function () {
    $offer = exchangeOffer();

    $this->get(route('marketplace.show', $offer->slug))->assertOk()->assertSee('Sign in to order')->assertSee(route('exchange.index'));
    $this->actingAs(userWithRole(Role::Client))->get(route('marketplace.show', $offer->slug))->assertSee('Place order');
    $this->actingAs($offer->owner)->get(route('marketplace.show', $offer->slug))->assertSee('This is your offer');
});
