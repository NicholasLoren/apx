<?php

namespace App\Livewire\Dashboard;

use App\Models\CommissionRate;
use App\Models\Profile;
use App\Support\Auditor;
use App\Support\Lists\Lists;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Settings → Commission: rates that override the default for services, for one
 * provider (an expert or company) or one service category (FR-83). The provider's
 * rate wins over the category's. Every rate stays inside the allowed range.
 */
class CommissionRates extends Component
{
    public string $scope = 'provider';

    public string $provider = '';

    public string $category = '';

    public string $rate = '';

    public string $note = '';

    public function mount(): void
    {
        $this->authorize('settings.view');
    }

    public function add(Auditor $auditor): void
    {
        $this->authorize('settings.commission');
        $min = (float) setting('commission.min_rate');
        $max = (float) setting('commission.max_rate');
        $data = $this->validate([
            'scope' => ['required', Rule::in(['provider', 'category'])],
            'provider' => ['exclude_unless:scope,provider', 'required', Rule::exists('profiles', 'user_id')],
            'category' => ['exclude_unless:scope,category', 'required', Rule::in(array_keys(Lists::options('service-categories')))],
            'rate' => ['required', 'numeric', 'min:'.$min, 'max:'.$max],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['rate.min' => __('Choose a rate from :min% to :max%.', ['min' => $min, 'max' => $max]), 'rate.max' => __('Choose a rate from :min% to :max%.', ['min' => $min, 'max' => $max])],
            ['provider' => __('provider'), 'category' => __('category'), 'rate' => __('rate')]);

        $key = $data['scope'] === 'provider' ? ['provider_id' => (int) $data['provider'], 'category' => null] : ['provider_id' => null, 'category' => $data['category']];
        $before = CommissionRate::where($key)->first()?->rate;
        $rate = CommissionRate::updateOrCreate($key, ['rate' => round((float) $data['rate'], 2), 'note' => trim((string) $data['note']) ?: null, 'updated_by' => auth()->id()]);
        $auditor->record('commission.rate_set', $rate, $key + ['from' => $before, 'to' => $rate->rate, 'note' => $rate->note]);
        $this->reset('provider', 'category', 'rate', 'note');
        $this->dispatch('toast', message: __('Rate saved. Orders agreed from now on use it.'));
    }

    public function remove(int $id, Auditor $auditor): void
    {
        $this->authorize('settings.commission');
        $rate = CommissionRate::findOrFail($id);
        $auditor->record('commission.rate_removed', null, ['provider_id' => $rate->provider_id, 'category' => $rate->category, 'rate' => $rate->rate]);
        $rate->delete();
        $this->dispatch('toast', message: __('Rate removed. The default applies again.'));
    }

    public function render()
    {
        return view('livewire.dashboard.commission-rates', [
            'rates' => CommissionRate::with('provider:id,name')->orderByRaw('provider_id is null')->orderBy('category')->get(),
            'providers' => Profile::with('owner:id,name')->whereNotNull('user_id')->get()->filter(fn ($p) => $p->owner)
                ->mapWithKeys(fn ($p) => [$p->user_id => $p->name.($p->name !== $p->owner->name ? ' ('.$p->owner->name.')' : '')])->sort()->all(),
            'categories' => Lists::options('service-categories'),
            'canEdit' => auth()->user()->can('settings.commission'),
            'range' => [setting('commission.min_rate'), setting('commission.max_rate')],
        ]);
    }
}
