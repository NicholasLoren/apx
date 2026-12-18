<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/** The P2P exchange (docs/09-p2p-exchange.md, step A): offers to buy from (Livewire `exchange.offers`) and how to sell. */
class ExchangeController extends Controller
{
    public function index(): View
    {
        return view('pages.exchange.index');
    }

    public function sell(): View
    {
        return view('pages.exchange.sell');
    }
}
