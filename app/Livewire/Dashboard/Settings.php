<?php

namespace App\Livewire\Dashboard;

use App\Models\Setting;
use App\Models\TextMessage;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Files\Disks;
use App\Support\Lists\Lists;
use App\Support\Payments\Pesapal;
use App\Support\Payments\PesapalException;
use App\Support\Search\Meilisearch;
use App\Support\Settings\Catalogue;
use App\Support\Settings\Countries;
use App\Support\Settings\Field;
use App\Support\Settings\Settings as Store;
use App\Support\Sms\AfricasTalking;
use App\Support\Sms\TextMessages;
use App\Support\WebpImage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Propaganistas\LaravelPhone\PhoneNumber;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;
use Throwable;

/**
 * Platform settings (D-11). Anyone with `settings.view` or a group's own
 * permission sees that group; changing it needs the group's permission
 * (settings.branding …). Every change is written to the audit log with the
 * old and new values.
 */
class Settings extends Component
{
    use WithFileUploads;

    /** The open section; each has its own page (/dashboard/settings/{group}). */
    #[Locked]
    public string $group = 'general';

    /** The values of the open group, by short name. */
    public array $values = [];

    /** Pictures waiting to be saved, by short name (branding.logo → images.logo). */
    public array $images = [];

    public bool $confirmReset = false;

    /** Email delivery and Text messages: where the test goes, and how it went. */
    public string $testTo = '';

    public ?array $testResult = null;

    /** Groups this person may see. */
    public static function visibleGroups(User $user): array
    {
        return array_keys(array_filter(Catalogue::GROUPS, fn ($g) => $user->can('settings.view') || $user->can($g[2]->value)));
    }

    public function mount(Store $store, string $group = 'general'): void
    {
        abort_unless(isset(Catalogue::GROUPS[$group]), 404);
        abort_unless(in_array($group, self::visibleGroups(auth()->user()), true), 403);
        $this->group = $group;
        $this->testTo = $group === 'sms' ? (string) auth()->user()->phone : (string) auth()->user()->email;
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

        $before = $this->forAudit($store->group($this->group));
        $changed = $store->save(collect($data)->mapWithKeys(fn ($v, $k) => ["{$this->group}.$k" => $v])->all(), auth()->user());
        if ($changed) {
            $short = fn ($k) => Str::after($k, '.');
            $after = $this->forAudit($store->group($this->group));
            $auditor->record('settings.updated', null, ['group' => $this->group, 'changes' => collect($changed)->mapWithKeys(fn ($k) => [
                $short($k) => ['from' => $before[$short($k)], 'to' => $after[$short($k)]],
            ])->all()]);
        }
        $this->load($store);
        $this->dispatch('toast', message: $changed ? __('Saved ').count($changed).' '.Str::plural('change', count($changed)).'.' : __('Nothing had changed.'));
    }

    /** A picture arrived from the editor: check it, convert it and save it straight away. */
    public function updatedImages($value, string $name): void
    {
        $this->authorizeGroup();
        $field = $this->fields()[$name] ?? null;
        abort_unless($field && $field->type === 'image', 422);
        $this->validate(["images.$name" => ['required', 'image', 'mimes:jpeg,png,webp', 'max:10240', 'dimensions:min_width='.$field->minSize[0].',min_height='.$field->minSize[1].',max_width=10000,max_height=10000']],
            ['images.*.dimensions' => __('The picture must be between ').$field->minSize[0].' × '.$field->minSize[1].__(' and 10,000 × 10,000 pixels.')], ["images.$name" => strtolower($field->label)]);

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
        app(Auditor::class)->record('settings.updated', null, ['group' => $this->group, 'changes' => [$name => ['from' => null, 'to' => __('new picture')]]]);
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

    /** Remove a saved password or key. */
    public function forgetSecret(string $name, Store $store, Auditor $auditor): void
    {
        $this->authorizeGroup();
        $field = $this->fields()[$name] ?? null;
        abort_unless($field && $field->type === 'secret', 422);
        if ($store->forgetSecret("{$this->group}.$name", auth()->user())) {
            $auditor->record('settings.updated', null, ['group' => $this->group, 'changes' => [$name => ['from' => __('saved'), 'to' => null]]]);
        }
        $this->dispatch('toast', message: __(':label removed.', ['label' => $field->label]));
    }

    /** Email delivery: send a short email now through the saved settings, and show what happened. */
    public function sendTestEmail(): void
    {
        $this->authorizeGroup();
        abort_unless($this->group === 'mail', 404);
        $to = $this->validate(['testTo' => ['required', 'email:rfc', 'max:255']], [], ['testTo' => __('address')])['testTo'];
        if (! $this->allowTest()) {
            return;
        }
        if (str_ends_with(strtolower($to), '.test')) {
            $this->testResult = ['ok' => false, 'message' => __('Addresses ending in .test never receive email. Send the test to a real mailbox.')];

            return;
        }
        try {
            Mail::raw(__('This is a test email from :site. If you are reading it, the platform can send email.', ['site' => config('app.name')]),
                fn ($m) => $m->to($to)->subject(__('Test email from :site', ['site' => config('app.name')])));
            $this->testResult = ['ok' => true, 'message' => __('Sent to :to through :how. Check the inbox, and the spam folder.', [
                'to' => $to, 'how' => match (config('mail.default')) {
                    'smtp' => config('mail.mailers.smtp.host'), 'log' => __('the log (nothing was really sent)'), default => config('mail.default')
                },
            ])];
        } catch (Throwable $e) {
            $this->testResult = ['ok' => false, 'message' => __('Not sent: :error', ['error' => Str::limit($e->getMessage(), 300)])];
        }
    }

    /** Online payments: check the Pesapal keys and register our notification address. */
    public function checkPesapal(Pesapal $pesapal): void
    {
        $this->authorizeGroup();
        abort_unless($this->group === 'payments', 404);
        if (! $this->allowTest()) {
            return;
        }
        try {
            $id = $pesapal->check();
            $this->testResult = ['ok' => true, 'message' => __('Connected to the :env account. Pesapal will notify :url about payments (notification id :id).', ['env' => $pesapal->environment(), 'url' => $pesapal->ipnUrl(), 'id' => $id])];
        } catch (PesapalException $e) {
            $this->testResult = ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /** Text messages: send one now (not through the queue) and show the answer and balance. */
    public function sendTestText(TextMessages $texts, AfricasTalking $provider): void
    {
        $this->authorizeGroup();
        abort_unless($this->group === 'sms', 404);
        $country = setting('formats.phone_country', 'UG');
        $to = $this->validate(['testTo' => ['required', 'string', 'max:30', 'phone:INTERNATIONAL,'.$country]], [], ['testTo' => __('number')])['testTo'];
        if (! $this->allowTest()) {
            return;
        }
        $message = TextMessage::create([
            'user_id' => auth()->id(), 'to' => (new PhoneNumber($to, $country))->formatE164(), 'kind' => 'test',
            'body' => __(':site: test message. Text messages are working.', ['site' => config('app.name')]),
        ]);
        $message = $texts->deliver($message);
        $balance = $message->status === 'sent' ? $provider->balance() : null;
        $this->testResult = $message->status === 'sent'
            ? ['ok' => true, 'message' => __('Sent to :to:cost.', ['to' => $message->to, 'cost' => $message->cost ? ' ('.$message->cost.')' : '']).($balance ? ' '.__('Balance left: :balance.', ['balance' => $balance]) : '')]
            : ['ok' => false, 'message' => __('Not sent: :error', ['error' => $message->error])];
    }

    /** T-22: is Meilisearch there, and rebuild its index now. */
    public function testSearch(Meilisearch $search): void
    {
        $this->authorizeGroup();
        abort_unless($this->group === 'search', 404);
        if ($this->allowTest()) {
            $this->testResult = $search->test();
        }
    }

    public function rebuildSearch(Meilisearch $search, Auditor $auditor): void
    {
        $this->authorizeGroup();
        abort_unless($this->group === 'search', 404);
        if (! $this->allowTest()) {
            return;
        }
        try {
            $count = $search->sync();
            $this->testResult = ['ok' => true, 'message' => trans_choice('Sent :count record to Meilisearch. Results reflect it within seconds.|Sent :count records to Meilisearch. Results reflect them within seconds.', $count)];
            $auditor->record('search.rebuilt', null, ['documents' => $count]);
        } catch (Throwable $e) {
            $this->testResult = ['ok' => false, 'message' => __('The index could not be rebuilt: :error', ['error' => Str::limit($e->getMessage(), 300)])];
        }
    }

    /** P0-16: the dummy upload: writes, reads and deletes a test file in the saved bucket. */
    public function testStorage(Auditor $auditor): void
    {
        $this->authorizeGroup();
        abort_unless($this->group === 'storage', 404);
        if (! $this->allowTest()) {
            return;
        }
        $this->testResult = Disks::test();
        $auditor->record('storage.tested', null, ['ok' => $this->testResult['ok']]);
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
        $this->dispatch('toast', message: __('Defaults restored for ').strtolower(Catalogue::GROUPS[$this->group][0]).'.');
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
            'showLists' => Lists::visibleTo($user),
            'texts' => $this->group === 'sms' ? TextMessage::latest('id')->limit(20)->get() : collect(),
            'textCounts' => $this->group === 'sms' ? TextMessage::where('created_at', '>=', now()->subDays(30))->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status') : collect(),
            'smsReady' => $this->group === 'sms' && app(AfricasTalking::class)->configured(),
        ]);
    }

    /** @return array<string, Field> short name => field */
    private function fields(): array
    {
        return collect(Catalogue::group($this->group))->mapWithKeys(fn (Field $f, $k) => [Str::after($k, '.') => $f])->all();
    }

    private function load(Store $store): void
    {
        // Secrets are never sent to the browser: their field starts empty, and empty keeps them.
        $this->values = collect($store->group($this->group))
            ->map(fn ($v, $k) => match ($this->fields()[$k]->type) {
                'number' => (string) $v, 'secret' => '', default => $v
            })->all();
    }

    /** Values for the audit log, with passwords and keys shown only as saved or not. */
    private function forAudit(array $values): array
    {
        return collect($values)->map(fn ($v, $k) => ($this->fields()[$k] ?? null)?->type === 'secret' ? ($v ? __('saved') : null) : $v)->all();
    }

    /** Five tests a minute per person: each one may cost money or count against a sending limit. */
    private function allowTest(): bool
    {
        if (RateLimiter::tooManyAttempts('settings-test:'.auth()->id(), 5)) {
            $this->testResult = ['ok' => false, 'message' => __('Too many tests. Wait a minute and try again.')];

            return false;
        }
        RateLimiter::hit('settings-test:'.auth()->id(), 60);
        $this->testResult = null;

        return true;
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
                $errors['values.decimal'] = __('Use a different character for decimals than for thousands.');
            }
            if (! in_array($data['currency'], $data['currencies'], true)) {
                $errors['values.currency'] = __('The default currency must be one sellers can use.');
            }
            if (! in_array($data['phone_country'], array_keys(Countries::all()), true)) {
                $errors['values.phone_country'] = __('Choose a country.');
            }
        }
        if ($this->group === 'mail' && $data['driver'] === 'smtp') {
            if (blank($data['host'])) {
                $errors['values.host'] = __('Enter the SMTP server, or choose the server\'s own settings.');
            }
            if (blank($data['from_address'])) {
                $errors['values.from_address'] = __('Enter the address emails come from. Mail services refuse addresses they do not know.');
            }
        }
        if ($this->group === 'payments' && $data['enabled']
            && ((blank($data['consumer_key']) && blank(setting('payments.consumer_key'))) || (blank($data['consumer_secret']) && blank(setting('payments.consumer_secret'))))) {
            $errors['values.enabled'] = __('Add the Pesapal consumer key and secret before turning online payments on.');
        }
        if ($this->group === 'sms' && $data['enabled'] && (blank($data['username']) || (blank($data['api_key']) && blank(setting('sms.api_key'))))) {
            $errors['values.enabled'] = __('Add the Africa\'s Talking username and API key before turning text messages on.');
        }
        if ($this->group === 'commission') {
            if ((float) $data['min_rate'] > (float) $data['max_rate']) {
                $errors['values.min_rate'] = __('The lowest rate cannot be above the highest.');
            }
            foreach (['rate_services', 'rate_ore', 'rate_tailings', 'rate_equipment'] as $key) {
                if ((float) $data[$key] < (float) $data['min_rate'] || (float) $data[$key] > (float) $data['max_rate']) {
                    $errors['values.'.$key] = __('Choose a rate from :min% to :max%.', ['min' => $data['min_rate'], 'max' => $data['max_rate']]);
                }
            }
            if ($data['enabled'] && $data['collection'] === 'invoice' && ! setting('invoices.enabled')) {
                $errors['values.collection'] = __('Commission invoices need invoices turned on in Settings → Invoices.');
            }
        }
        if ($this->group === 'exports' && (int) $data['now_rows'] > (int) $data['max_rows']) {
            $errors['values.now_rows'] = __('This cannot be more than the most rows in one export.');
        }
        if ($this->group === 'uploads' && (int) $data['photo_min_width'] > (int) $data['photo_max_side']) {
            $errors['values.photo_min_width'] = __('The smallest width cannot be more than the size photos are scaled to.');
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
