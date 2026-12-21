<?php

namespace App\Livewire\Dashboard;

use App\Models\Listing;
use App\Models\Mineral;
use App\Models\Service;
use App\Support\Auditor;
use App\Support\Lists\Lists;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard → Services (FR-10 to FR-12): the offerings in the public services
 * catalogue, their activities and packages in order, related minerals and
 * standards. Needs services.browse to open, services.update to change and
 * reorder, services.create to add and services.delete to remove one.
 */
class Services extends Component
{
    /** The offering being edited, by slug; empty while adding one. */
    #[Url(as: 'service', except: '')]
    public string $slug = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Locked]
    public bool $creating = false;

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(): void
    {
        $this->authorize('services.browse');

        if (! $this->creating && ! Service::where('slug', $this->slug)->exists()) {
            $this->slug = (string) Service::orderBy('family')->ordered()->value('slug');
        }
        $this->loadForm();
    }

    public function updatedSlug(): void
    {
        $this->authorize('services.browse');
        $this->creating = false;
        $this->resetValidation();
        $this->loadForm();
    }

    public function create(): void
    {
        $this->authorize('services.create');
        $this->creating = true;
        $this->slug = '';
        $this->resetValidation();
        $this->loadForm();
    }

    public function cancelCreate(): void
    {
        $this->creating = false;
        $this->mount();
    }

    /** Activities and packages are edited in the form and saved with it. */
    public function addActivity(): void
    {
        $this->authorizeEdit();
        $this->form['activities'][] = '';
    }

    public function addPackage(): void
    {
        $this->authorizeEdit();
        $this->form['packages'][] = ['title' => '', 'scope' => '', 'duration' => '', 'amount' => '', 'currency' => setting('formats.currency', 'USD')];
    }

    /** @param 'activities'|'packages' $list */
    public function moveItem(string $list, int $index, int $by): void
    {
        $this->authorizeEdit();
        abort_unless(in_array($list, ['activities', 'packages'], true), 404);
        $items = array_values($this->form[$list]);
        $to = $index + ($by < 0 ? -1 : 1);
        if (! isset($items[$index], $items[$to])) {
            return;
        }
        [$items[$index], $items[$to]] = [$items[$to], $items[$index]];
        $this->form[$list] = $items;
    }

    /** @param 'activities'|'packages' $list */
    public function removeItem(string $list, int $index): void
    {
        $this->authorizeEdit();
        abort_unless(in_array($list, ['activities', 'packages'], true), 404);
        $items = array_values($this->form[$list]);
        unset($items[$index]);
        $this->form[$list] = array_values($items);
        $this->resetValidation();
    }

    public function save(Auditor $auditor): void
    {
        $service = $this->creating ? new Service : $this->service();
        $this->authorize($this->creating ? 'services.create' : 'services.update');

        $this->form['activities'] = array_values(array_filter(array_map('trim', $this->form['activities']), fn ($a) => $a !== ''));
        $data = $this->validate($this->rules($service), $this->messages(), $this->attributes())['form'];

        $fields = [
            'family' => $data['family'],
            'category' => $data['category'],
            'title' => $data['title'],
            'summary' => $data['summary'],
            'body' => $data['body'] ?: null,
            'icon' => $data['icon'],
            'consultation_service' => $data['consultation_service'] ?: null,
            'standards' => array_values(array_unique($data['standards'] ?? [])) ?: null,
            'published' => $data['published'],
            'updated_by' => auth()->id(),
        ];
        $packages = collect($data['packages'] ?? [])->values()->map(fn ($p, $i) => [
            'title' => $p['title'],
            'scope' => self::lines($p['scope']),
            'duration' => $p['duration'] ?: null,
            'price_minor' => is_numeric($p['amount']) ? (int) round((float) $p['amount'] * (10 ** (Listing::CURRENCIES[$p['currency']] ?? 2))) : null,
            'currency' => is_numeric($p['amount']) ? $p['currency'] : null,
            'sort' => $i,
        ])->all();

        $before = $this->creating ? null : $this->snapshot($service);

        DB::transaction(function () use ($service, $fields, $data, $packages) {
            if ($this->creating) {
                $fields['slug'] = $this->uniqueSlug($fields['title']);
                $fields['sort'] = (int) Service::max('sort') + 1;
            }
            $service->fill($fields)->save();

            $service->activities()->delete();
            $service->activities()->createMany(collect($data['activities'])->map(fn ($title, $i) => ['title' => $title, 'sort' => $i])->all());
            $service->packages()->delete();
            $service->packages()->createMany($packages);
            $service->minerals()->sync(array_map('intval', $data['minerals'] ?? []));
        });

        if ($this->creating) {
            $auditor->record('service.created', $service, ['title' => $service->title]);
            $this->creating = false;
            $this->slug = $service->slug;
            $message = $service->title.__(' added to the services.');
        } else {
            $after = $this->snapshot($service->refresh());
            $changes = collect($after)->filter(fn ($to, $key) => $to !== $before[$key])
                ->map(fn ($to, $key) => ['from' => $before[$key], 'to' => $to])->all();
            if ($changes) {
                $auditor->record('service.updated', $service, ['title' => $service->title, 'changes' => $changes]);
            }
            $message = $changes ? $service->title.' saved.' : __('No changes to save.');
        }

        $this->loadForm();
        $this->dispatch('toast', message: $message);
    }

    /** Move the offering up or down within its family (the order on the public pages). */
    public function move(int $by, Auditor $auditor): void
    {
        $this->authorize('services.update');
        $service = $this->service();
        $ids = Service::where('family', $service->family)->ordered()->pluck('id')->all();
        $at = array_search($service->id, $ids, true);
        $to = $at + ($by < 0 ? -1 : 1);
        if (! isset($ids[$to])) {
            return;
        }
        [$ids[$at], $ids[$to]] = [$ids[$to], $ids[$at]];
        $base = (int) Service::whereIn('id', $ids)->min('sort');

        DB::transaction(function () use ($ids, $base) {
            foreach ($ids as $i => $id) {
                Service::whereKey($id)->update(['sort' => $base + $i]);
            }
        });
        $auditor->record('service.reordered', $service, ['title' => $service->title, 'family' => $service->family]);
    }

    public function delete(Auditor $auditor): void
    {
        $this->authorize('services.delete');
        $service = $this->service();

        $auditor->record('service.deleted', $service, ['title' => $service->title]);
        $service->delete();
        $this->slug = '';
        $this->mount();
        $this->dispatch('toast', message: $service->title.__(' removed from the services.'));
    }

    public function render()
    {
        $user = auth()->user();
        $service = $this->creating ? null : Service::with('editor:id,name')->where('slug', $this->slug)->first();

        return view('livewire.dashboard.services', [
            'services' => Service::query()
                ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
                ->ordered()->get(['id', 'slug', 'title', 'family', 'published'])->groupBy('family'),
            'service' => $service,
            'position' => $service ? $this->position($service) : null,
            'minerals' => Mineral::orderBy('sort')->orderBy('name')->pluck('name', 'id')->all(),
            'bookAs' => Lists::options('services', $service?->consultation_service),
            'categories' => Lists::options('service-categories', $service?->category),
            'currencies' => $this->currencies(),
            'can' => ['update' => $user->can('services.update'), 'create' => $user->can('services.create'), 'delete' => $user->can('services.delete')],
        ]);
    }

    private function authorizeEdit(): void
    {
        $this->authorize($this->creating ? 'services.create' : 'services.update');
    }

    private function service(): Service
    {
        return Service::where('slug', $this->slug)->firstOrFail();
    }

    /** [index, count] of the offering within its family, for the move buttons. */
    private function position(Service $service): array
    {
        $ids = Service::where('family', $service->family)->ordered()->pluck('id')->all();

        return [array_search($service->id, $ids, true), count($ids)];
    }

    private function loadForm(): void
    {
        $s = $this->creating ? null : Service::with(['activities', 'packages', 'minerals:id'])->where('slug', $this->slug)->first();

        $this->form = [
            'family' => $s->family ?? 'core',
            'category' => $s->category ?? '',
            'title' => $s->title ?? '',
            'summary' => $s->summary ?? '',
            'body' => $s->body ?? '',
            'icon' => $s->icon ?? 'briefcase',
            'consultation_service' => $s->consultation_service ?? '',
            'standards' => $s->standards ?? [],
            'minerals' => $s ? $s->minerals->pluck('id')->map(fn ($id) => (string) $id)->all() : [],
            'published' => $s->published ?? true,
            'activities' => $s ? $s->activities->pluck('title')->all() : [],
            'packages' => $s ? $s->packages->map(fn ($p) => [
                'title' => $p->title,
                'scope' => implode("\n", $p->scope ?? []),
                'duration' => $p->duration ?? '',
                'amount' => $p->price_minor === null ? '' : (string) ($p->price_minor / (10 ** (Listing::CURRENCIES[$p->currency] ?? 2))),
                'currency' => $p->currency ?? setting('formats.currency', 'USD'),
            ])->all() : [],
        ];
    }

    /** What the audit log compares: the offering's fields and its lists. */
    private function snapshot(Service $service): array
    {
        $service->load(['activities', 'packages', 'minerals:id,name']);

        return [
            ...$service->only(['family', 'category', 'title', 'summary', 'body', 'icon', 'consultation_service', 'standards', 'published']),
            'activities' => $service->activities->pluck('title')->all(),
            'packages' => $service->packages->map(fn ($p) => [$p->title, $p->scope, $p->duration, $p->price_minor, $p->currency])->all(),
            'minerals' => $service->minerals->pluck('name')->sort()->values()->all(),
        ];
    }

    private function currencies(): array
    {
        $used = collect($this->form['packages'] ?? [])->pluck('currency')->filter()->all();

        return array_values(array_unique([...setting('formats.currencies', ['USD']), ...$used]));
    }

    private function rules(Service $service): array
    {
        return [
            'form.family' => ['required', Rule::in(array_keys(Service::FAMILIES))],
            'form.category' => ['required', Rule::in(array_keys(Lists::options('service-categories', $service->category)))],
            'form.title' => ['required', 'string', 'max:120', Rule::unique('services', 'title')->ignore($service->id)],
            'form.summary' => ['required', 'string', 'max:300'],
            'form.body' => ['nullable', 'string', 'max:5000'],
            'form.icon' => ['required', Rule::in(array_keys(Service::ICONS))],
            'form.consultation_service' => ['nullable', Rule::in(array_keys(Lists::options('services', $service->consultation_service)))],
            'form.standards' => ['array', 'max:20'],
            'form.standards.*' => [Rule::in(array_merge(array_values(Lists::names('standards')), $service->standards ?? []))], // FR-120: from the list; one already on the service stays valid
            'form.minerals' => ['array', 'max:100'],
            'form.minerals.*' => ['integer', Rule::exists('minerals', 'id')],
            'form.published' => ['boolean'],
            'form.activities' => ['array', 'max:40'],
            'form.activities.*' => ['string', 'max:200'],
            'form.packages' => ['array', 'max:6'],
            'form.packages.*.title' => ['required', 'string', 'max:120'],
            'form.packages.*.scope' => ['required', 'string', 'max:2000'],
            'form.packages.*.duration' => ['nullable', 'string', 'max:80'],
            'form.packages.*.amount' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'form.packages.*.currency' => ['required', Rule::in($this->currencies())],
        ];
    }

    private function messages(): array
    {
        return [
            'form.category.required' => __('Choose a category.'),
            'form.category.in' => __('Choose a category from the list.'),
            'form.packages.*.title.required' => __('Give the package a name.'),
            'form.packages.*.scope.required' => __('List what the package includes, one item per line.'),
            'form.packages.*.amount.numeric' => __('Enter a price, or leave it empty to show “Quote”.'),
        ];
    }

    private function attributes(): array
    {
        return ['form.title' => 'name', 'form.summary' => 'summary', 'form.consultation_service' => __('booking type'), 'form.activities.*' => 'activity', 'form.minerals.*' => 'mineral'];
    }

    /** Non-empty trimmed lines. @return list<string> */
    private static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), fn ($l) => $l !== ''));
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 70, '') ?: 'service';
        $slug = $base;
        for ($i = 2; in_array($slug, Service::RESERVED_SLUGS, true) || Service::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
