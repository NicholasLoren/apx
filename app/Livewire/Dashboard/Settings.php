<?php

namespace App\Livewire\Dashboard;

use App\Models\Setting;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Settings\Catalogue;
use App\Support\Settings\Countries;
use App\Support\Settings\Field;
use App\Support\Settings\Settings as Store;
use App\Support\WebpImage;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

/**
 * Platform settings (D-11). Anyone with `settings.view` or a group's own
 * permission sees that group; changing it needs the group's permission
 * (settings.branding …). Every change is written to the audit log with the
 * old and new values.
 */
class Settings extends Component
{
    use WithFileUploads;

    #[Url(as: 'tab')]
    public string $group = 'general';

    /** The values of the open group, by short name. */
    public array $values = [];

    /** Pictures waiting to be saved, by short name (branding.logo → images.logo). */
    public array $images = [];

    public bool $confirmReset = false;

    /** Groups this person may see. */
    public static function visibleGroups(User $user): array
    {
        return array_keys(array_filter(Catalogue::GROUPS, fn ($g) => $user->can('settings.view') || $user->can($g[2]->value)));
    }

    public function mount(Store $store): void
    {
        $groups = self::visibleGroups(auth()->user());
        abort_unless($groups, 403);
        if (! in_array($this->group, $groups, true)) {
            $this->group = $groups[0];
        }
        $this->load($store);
    }

    public function updatedGroup(Store $store): void
    {
        abort_unless(in_array($this->group, self::visibleGroups(auth()->user()), true), 403);
        $this->resetValidation();
        $this->confirmReset = false;
        $this->load($store);
    }

    public function save(Store $store, Auditor $auditor): void
    {
        $this->authorizeGroup();
        $fields = $this->fields();
        $rules = [];
        foreach ($fields as $name => $field) {
            if ($field->type !== 'image') {
                $rules["values.$name"] = $field->rules;
                if ($field->type === 'multiselect') {
                    $rules["values.$name.*"] = ['string', Rule::in(array_keys($field->options))];
                }
            }
        }
        $attributes = collect($fields)->mapWithKeys(fn (Field $f, $n) => ["values.$n" => strtolower($f->label)])->all();
        $data = $this->validate($rules, [], $attributes)['values'] ?? [];
        $this->crossCheck($data);

        $before = $store->group($this->group);
        $changed = $store->save(collect($data)->mapWithKeys(fn ($v, $k) => ["{$this->group}.$k" => $v])->all(), auth()->user());
        if ($changed) {
            $short = fn ($k) => Str::after($k, '.');
            $auditor->record('settings.updated', null, ['group' => $this->group, 'changes' => collect($changed)->mapWithKeys(fn ($k) => [
                $short($k) => ['from' => $before[$short($k)], 'to' => $store->get($k)],
            ])->all()]);
        }
        $this->load($store);
        $this->dispatch('toast', message: $changed ? 'Saved '.count($changed).' '.Str::plural('change', count($changed)).'.' : 'Nothing had changed.');
    }

    /** A picture arrived from the editor: check it, convert it and save it straight away. */
    public function updatedImages($value, string $name): void
    {
        $this->authorizeGroup();
        $field = $this->fields()[$name] ?? null;
        abort_unless($field && $field->type === 'image', 422);
        $this->validate(["images.$name" => ['required', 'image', 'mimes:jpeg,png,webp', 'max:10240', 'dimensions:min_width='.$field->minSize[0].',min_height='.$field->minSize[1].',max_width=10000,max_height=10000']],
            ['images.*.dimensions' => 'The picture must be between '.$field->minSize[0].' × '.$field->minSize[1].' and 10,000 × 10,000 pixels.'], ["images.$name" => strtolower($field->label)]);

        $file = $this->images[$name];
        $key = "{$this->group}.$name";
        if ($key === 'branding.favicon') {
            // Browsers want PNG icons; one large square is kept and the sizes are made from it.
            $path = tempnam(sys_get_temp_dir(), 'apx-icon').'.png';
            Image::load($file->getRealPath())->fit(Fit::Crop, 512, 512)->format('png')->save($path);
            app(Store::class)->saveImage($key, $path, Str::random(24).'.png', auth()->user());
        } else {
            app(Store::class)->saveImage($key, WebpImage::make($file->getRealPath(), 1200, 90), Str::random(24).'.webp', auth()->user());
        }
        app(Auditor::class)->record('settings.updated', null, ['group' => $this->group, 'changes' => [$name => ['from' => null, 'to' => 'new picture']]]);
        unset($this->images[$name]);
        $this->dispatch('toast', message: $field->label.' saved.');
    }

    public function removeImage(string $name, Store $store, Auditor $auditor): void
    {
        $this->authorizeGroup();
        abort_unless(($this->fields()[$name] ?? null)?->type === 'image', 422);
        $store->removeImage("{$this->group}.$name", auth()->user());
        $auditor->record('settings.updated', null, ['group' => $this->group, 'changes' => [$name => ['from' => 'picture', 'to' => null]]]);
        $this->dispatch('toast', message: $this->fields()[$name]->label.' removed.');
    }

    public function resetGroup(Store $store, Auditor $auditor): void
    {
        $this->authorizeGroup();
        $changed = $store->reset($this->group, auth()->user());
        if ($changed) {
            $auditor->record('settings.reset', null, ['group' => $this->group, 'keys' => $changed]);
        }
        $this->confirmReset = false;
        $this->load($store);
        $this->dispatch('toast', message: 'Defaults restored for '.strtolower(Catalogue::GROUPS[$this->group][0]).'.');
    }

    public function render(Store $store)
    {
        $user = auth()->user();
        $last = Setting::with('editor:id,name')->whereIn('key', array_keys(Catalogue::group($this->group)))->latest('updated_at')->first();

        return view('livewire.dashboard.settings', [
            'groups' => Arr::only(Catalogue::GROUPS, self::visibleGroups($user)),
            'fields' => $this->fields(),
            'canEdit' => $this->mayEdit(),
            'last' => $last,
            'saved' => $store->group($this->group),
            'defaults' => collect($this->fields())->map->default->all(),
        ]);
    }

    /** @return array<string, Field> short name => field */
    private function fields(): array
    {
        return collect(Catalogue::group($this->group))->mapWithKeys(fn (Field $f, $k) => [Str::after($k, '.') => $f])->all();
    }

    private function load(Store $store): void
    {
        $this->values = collect($store->group($this->group))
            ->map(fn ($v, $k) => $this->fields()[$k]->type === 'number' ? (string) $v : $v)->all();
    }

    private function mayEdit(): bool
    {
        return isset(Catalogue::GROUPS[$this->group]) && auth()->user()->can(Catalogue::GROUPS[$this->group][2]->value);
    }

    private function authorizeGroup(): void
    {
        abort_unless($this->mayEdit(), 403);
    }

    /** Rules that involve more than one setting. */
    private function crossCheck(array $data): void
    {
        $errors = [];
        if ($this->group === 'formats') {
            if ($data['thousands'] === $data['decimal']) {
                $errors['values.decimal'] = 'Use a different character for decimals than for thousands.';
            }
            if (! in_array($data['currency'], $data['currencies'], true)) {
                $errors['values.currency'] = 'The default currency must be one sellers can use.';
            }
            if (! in_array($data['phone_country'], array_keys(Countries::all()), true)) {
                $errors['values.phone_country'] = 'Choose a country.';
            }
        }
        if ($this->group === 'exports' && (int) $data['now_rows'] > (int) $data['max_rows']) {
            $errors['values.now_rows'] = 'This cannot be more than the most rows in one export.';
        }
        if ($this->group === 'uploads' && (int) $data['photo_min_width'] > (int) $data['photo_max_side']) {
            $errors['values.photo_min_width'] = 'The smallest width cannot be more than the size photos are scaled to.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
