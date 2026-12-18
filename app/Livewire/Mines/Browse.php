<?php

namespace App\Livewire\Mines;

use App\Models\District;
use App\Models\Mine;
use App\Models\Mineral;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** The public mines register (FR-47), by mineral and district. Filters live in the URL. */
class Browse extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $mineral = '';

    #[Url(except: '')]
    public string $district = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $mines = Mine::published()
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->when($this->mineral !== '', fn ($q) => $q->whereHas('minerals', fn ($q) => $q->where('slug', $this->mineral)))
            ->when($this->district !== '', fn ($q) => $q->whereHas('district', fn ($q) => $q->where('slug', $this->district)))
            ->with('district:id,name,slug', 'minerals:id,name,slug')->withCount(['listings' => fn ($q) => $q->published()])
            ->orderBy('name')->paginate(30);

        return view('livewire.mines.browse', [
            'mines' => $mines,
            'mineralOptions' => Mineral::whereHas('mines', fn ($q) => $q->published())->orderBy('name')->pluck('name', 'slug')->all(),
            'districtOptions' => District::whereHas('mines', fn ($q) => $q->published())->orderBy('name')->pluck('name', 'slug')->all(),
        ]);
    }
}
