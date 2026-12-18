<?php

namespace App\Livewire\Experts;

use App\Models\District;
use App\Models\Mineral;
use App\Models\Profile;
use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The experts index (FR-52): live profiles of professionals and companies,
 * filtered by discipline, commodity, district, experience, availability and
 * kind. Filters live in the URL.
 */
class Browse extends Component
{
    use WithPagination;

    public const EXPERIENCE = ['' => 'Any experience', '3' => '3 years or more', '5' => '5 years or more', '10' => '10 years or more', '15' => '15 years or more'];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $mineral = '';

    #[Url(except: '')]
    public string $district = '';

    #[Url(except: '')]
    public string $experience = '';

    #[Url(except: false)]
    public bool $available = false;

    #[Url(except: '')]
    public string $kind = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clear(): void
    {
        $this->reset('search', 'category', 'mineral', 'district', 'experience', 'available', 'kind');
        $this->resetPage();
    }

    public static function live(): Builder
    {
        return Profile::published()->experts();
    }

    public function render()
    {
        $profiles = self::live()
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('headline', 'like', '%'.$this->search.'%')->orWhere('title', 'like', '%'.$this->search.'%')))
            ->when($this->category !== '', fn ($q) => $q->whereJsonContains('disciplines', $this->category))
            ->when($this->mineral !== '', fn ($q) => $q->whereHas('minerals', fn ($q) => $q->where('slug', $this->mineral)))
            ->when($this->district !== '', fn ($q) => $q->whereHas('districts', fn ($q) => $q->where('slug', $this->district)))
            ->when(is_numeric($this->experience), fn ($q) => $q->where('years_experience', '>=', (int) $this->experience))
            ->when($this->available, fn ($q) => $q->where('availability', 'available'))
            ->when(array_key_exists($this->kind, Profile::KINDS), fn ($q) => $q->where('kind', $this->kind))
            ->with('districts', 'owner.media', 'media')
            ->orderByRaw("availability = 'unavailable'")->latest('published_at')
            ->paginate(24);

        $live = self::live()->select('profiles.id');

        return view('livewire.experts.browse', [
            'profiles' => $profiles,
            'categories' => array_intersect_key(Lists::names('experts'), array_flip(self::live()->pluck('disciplines')->flatten()->filter()->unique()->all())),
            'minerals' => Mineral::whereHas('profiles', fn ($q) => $q->whereIn('profiles.id', $live))->orderBy('sort')->pluck('name', 'slug')->all(),
            'districts' => District::whereHas('profiles', fn ($q) => $q->whereIn('profiles.id', $live))->orderBy('name')->pluck('name', 'slug')->all(),
        ]);
    }
}
