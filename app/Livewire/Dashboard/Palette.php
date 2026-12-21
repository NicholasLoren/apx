<?php

namespace App\Livewire\Dashboard;

use App\Enums\Scope;
use App\Models\Consultation;
use App\Models\Listing;
use App\Models\User;
use App\Support\Dashboard\Menu;
use Livewire\Component;

/**
 * "Search or jump to…" (Ctrl K): pages and actions the user may open, and,
 * from two characters on, users, listings and consultations they may view.
 */
class Palette extends Component
{
    public string $q = '';

    /** @return list<array{title: string, sub: string, url: string, icon: string}> */
    private function results(User $user): array
    {
        $q = trim(mb_substr($this->q, 0, 80));
        $match = fn (string $text) => $q === '' || str_contains(mb_strtolower($text), mb_strtolower($q));

        $pages = collect(Menu::for($user))->flatMap(fn ($s) => $s['items'])->filter(fn ($i) => $i['url'] && $match($i['label']))
            ->map(fn ($i) => ['title' => $i['label'], 'sub' => __('Page'), 'url' => $i['url'], 'icon' => $i['icon']]);

        $actions = collect([
            $user->can('listings.create') ? ['title' => __('New listing'), 'sub' => __('Action'), 'url' => route('dashboard.listings.create'), 'icon' => 'plus'] : null,
            $user->can('invitations.create') ? ['title' => __('Invite someone'), 'sub' => __('Action'), 'url' => route('dashboard.invitations', ['invite' => 1]), 'icon' => 'mail-plus'] : null,
            ['title' => __('Account settings'), 'sub' => __('Action'), 'url' => route('account'), 'icon' => 'user-round-cog'],
        ])->filter(fn ($a) => $a && $match($a['title']));

        $records = collect();
        if (mb_strlen($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';

            if ($user->can('users.browse')) {
                $records = $records->merge(User::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))->limit(5)->get()
                    ->map(fn ($u) => ['title' => $u->name, 'sub' => __('User · ').$u->email, 'url' => route('dashboard.users.show', $u), 'icon' => 'user']));
            }
            if ($scope = $user->grant('listings.browse')) {
                $records = $records->merge(Listing::where('title', 'like', $like)->when($scope === Scope::Own, fn ($w) => $w->where('owner_id', $user->id))->limit(5)->get()
                    ->map(fn ($l) => ['title' => $l->title, 'sub' => __('Listing · L-').$l->id.' · '.$l->status->label(), 'url' => route('dashboard.listings.show', $l), 'icon' => 'package']));
            }
            if ($scope = $user->grant('consultations.browse')) {
                $records = $records->merge(Consultation::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))
                    ->when($scope === Scope::Own, fn ($w) => $w->where('user_id', $user->id))->limit(5)->get()
                    ->map(fn ($c) => ['title' => '#'.$c->id.' '.$c->name, 'sub' => __('Consultation · ').$c->serviceLabel(), 'url' => route('dashboard.consultations.show', $c), 'icon' => 'message-square']));
            }
        }

        return $pages->merge($actions)->merge($records)->take(14)->values()->all();
    }

    public function render()
    {
        return view('livewire.dashboard.palette', ['results' => $this->results(auth()->user())]);
    }
}
