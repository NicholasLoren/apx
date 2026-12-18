<?php

namespace App\Livewire\Suppliers;

use App\Models\District;
use App\Models\Listing;
use App\Models\Profile;
use App\Support\Lists\Lists;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** The supplier directory (FR-55): live supplier profiles, by equipment type and district. Filters live in the URL. */
class Browse extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $district = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $suppliers = Profile::published()->where('kind', 'supplier')
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('headline', 'like', '%'.$this->search.'%')))
            ->when($this->category !== '', fn ($q) => $q->whereJsonContains('disciplines', $this->category))
            ->when($this->district !== '', fn ($q) => $q->whereHas('districts', fn ($q) => $q->where('slug', $this->district)))
            ->with('districts', 'owner.media', 'media')->latest('published_at')->paginate(24);
        $products = Listing::published()->whereHas('type', fn ($q) => $q->where('slug', 'equipment'))
            ->whereIn('owner_id', $suppliers->getCollection()->pluck('user_id'))->selectRaw('owner_id, count(*) as n')->groupBy('owner_id')->pluck('n', 'owner_id');

        return view('livewire.suppliers.browse', [
            'suppliers' => $suppliers, 'products' => $products,
            'categories' => Lists::options('equipment-categories'),
            'districts' => District::whereHas('profiles', fn ($q) => $q->published()->where('kind', 'supplier'))->orderBy('name')->pluck('name', 'slug')->all(),
        ]);
    }
}
