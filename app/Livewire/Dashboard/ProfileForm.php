<?php

namespace App\Livewire\Dashboard;

use App\Enums\ProfileStatus;
use App\Models\District;
use App\Models\Listing;
use App\Models\Mineral;
use App\Models\Profile;
use App\Models\Service;
use App\Support\Auditor;
use App\Support\Lists\Lists;
use App\Support\Network\Profiles;
use App\Support\Network\ProviderServices;
use App\Support\WebpImage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Dashboard → My profile (FR-50, FR-51). A professional's or company's own
 * profile: edit it, submit it for review, see its enquiries, and manage a
 * company's people (or, for a professional, the companies that invited them).
 * The kind is in the URL; each user has at most one profile of each kind.
 */
class ProfileForm extends Component
{
    use WithFileUploads;

    public const MAX_DISTRICTS = 20;

    public const MAX_WORK_FILES = 6;

    #[Url(except: '')]
    public string $kind = '';

    #[Url(except: 'profile')]
    public string $tab = 'profile';

    public string $name = '';

    public string $title = '';

    public string $headline = '';

    public string $bio = '';

    public array $disciplines = [];

    public array $minerals = [];

    public array $districtIds = [];

    public string $addDistrict = '';

    public string $yearsExperience = '';

    public array $languages = [];

    public string $qualifications = '';

    public string $certifications = '';

    public string $memberships = '';

    public string $projects = '';

    public string $contribution = '';

    public string $fees = '';

    public string $availability = 'available';

    public string $website = '';

    public string $links = '';

    public $logo = null;

    public $work = null;

    /** FR-13: the provider service being edited (0 = new), and its fields. */
    public int $editing = -1;

    public array $svc = ['title' => '', 'service_id' => '', 'scope' => '', 'deliverables' => '', 'information_needed' => '', 'duration' => '', 'price' => '', 'currency' => ''];

    public string $memberEmail = '';

    public string $memberRole = '';

    public function mount(): void
    {
        $profiles = auth()->user()->profiles()->get();
        if (! array_key_exists($this->kind, Profile::KINDS)) {
            $this->kind = $profiles->first()?->kind ?? '';
        }
        if ($profile = $this->profile()) {
            $this->fillFrom($profile);
        }
    }

    private function profile(): ?Profile
    {
        return $this->kind === '' ? null : auth()->user()->profiles()->where('kind', $this->kind)->first();
    }

    private function mine(): Profile
    {
        $profile = $this->profile();
        abort_unless($profile && auth()->user()->mayOn('profiles.update', $profile, 'user_id'), 403);

        return $profile;
    }

    private function fillFrom(Profile $p): void
    {
        $this->name = $p->name;
        $this->title = (string) $p->title;
        $this->headline = (string) $p->headline;
        $this->bio = (string) $p->bio;
        $this->disciplines = $p->disciplines ?? [];
        $this->minerals = $p->minerals()->pluck('slug')->all();
        $this->districtIds = $p->districts()->pluck('districts.id')->map(fn ($id) => (int) $id)->all();
        $this->yearsExperience = $p->years_experience === null ? '' : (string) $p->years_experience;
        $this->languages = $p->languages ?? [];
        foreach (['qualifications', 'certifications', 'memberships', 'projects', 'contribution', 'fees', 'website'] as $field) {
            $this->{$field} = (string) $p->{$field};
        }
        $this->availability = $p->availability;
        $this->links = implode("\n", $p->links ?? []);
    }

    public function switchKind(string $kind): void
    {
        $this->kind = array_key_exists($kind, Profile::KINDS) ? $kind : '';
        $this->tab = 'profile';
        $this->resetValidation();
        if ($profile = $this->profile()) {
            $this->fillFrom($profile);
        }
    }

    public function create(Profiles $profiles, string $kind): void
    {
        $profile = $profiles->create(auth()->user(), $kind);
        $this->switchKind($profile->kind);
        $this->dispatch('toast', message: __('Profile started. Fill it in, then submit it for review.'));
    }

    public function updatedAddDistrict(): void
    {
        $id = (int) $this->addDistrict;
        if ($id && ! in_array($id, $this->districtIds, true) && count($this->districtIds) < self::MAX_DISTRICTS && District::whereKey($id)->exists()) {
            $this->districtIds[] = $id;
        }
        $this->addDistrict = '';
    }

    public function removeDistrict(int $id): void
    {
        $this->districtIds = array_values(array_filter($this->districtIds, fn ($d) => $d !== $id));
    }

    /** Where disciplines come from: equipment categories for a supplier (FR-55). */
    private function listName(): string
    {
        return $this->kind === 'supplier' ? 'equipment-categories' : 'experts';
    }

    protected function rules(): array
    {
        $company = $this->kind === 'company';

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'disciplines' => ['array', 'max:8'],
            'disciplines.*' => [Rule::in(array_keys(Lists::names($this->listName())))], // a hidden one already chosen stays valid (FR-54)
            'minerals' => ['array', 'max:12'],
            'minerals.*' => [Rule::exists('minerals', 'slug')],
            'districtIds' => ['array', 'max:'.self::MAX_DISTRICTS],
            'yearsExperience' => ['nullable', 'integer', 'min:0', 'max:'.($company ? 150 : 70)],
            'languages' => ['array', 'max:10'],
            'languages.*' => [Rule::in(array_keys(Profile::LANGUAGES))],
            'qualifications' => ['nullable', 'string', 'max:3000'],
            'certifications' => ['nullable', 'string', 'max:3000'],
            'memberships' => ['nullable', 'string', 'max:2000'],
            'projects' => ['nullable', 'string', 'max:5000'],
            'contribution' => ['nullable', 'string', 'max:3000'],
            'fees' => ['nullable', 'string', 'max:300'],
            'availability' => ['required', Rule::in(array_keys(Profile::AVAILABILITY))],
            'website' => ['nullable', 'url:https,http', 'max:255'],
            'links' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => $this->kind === 'company' ? __('Enter the company name.') : __('Enter your name as clients should see it.'),
            'disciplines.max' => __('Choose up to 8 disciplines: the ones you are best at.'),
            'minerals.max' => __('Choose up to 12 commodities.'),
            'website.url' => 'Enter the full address, starting with https://',
            'yearsExperience.integer' => __('Enter a whole number of years.'),
        ];
    }

    /** @return list<string> one URL per line, http(s) only, up to 5 */
    private function linkList(): array
    {
        $links = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', $this->links)))));
        foreach ($links as $link) {
            if (! filter_var($link, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $link) || mb_strlen($link) > 255) {
                $this->addError('links', 'Put one full address per line, each starting with https://');

                return [];
            }
        }
        if (count($links) > 5) {
            $this->addError('links', __('Add up to 5 links.'));

            return [];
        }

        return $links;
    }

    public function save(Profiles $profiles): void
    {
        $profile = $this->mine();
        $this->validate();
        $links = $this->linkList();
        if ($this->getErrorBag()->has('links')) {
            return;
        }

        $clean = fn (string $v) => filled(trim($v)) ? trim($v) : null;
        $profiles->save(auth()->user(), $profile, [
            'name' => trim($this->name),
            'title' => $clean($this->title),
            'headline' => $clean($this->headline),
            'bio' => $clean($this->bio),
            'disciplines' => array_values(array_unique($this->disciplines)) ?: null,
            'years_experience' => $this->yearsExperience === '' ? null : (int) $this->yearsExperience,
            'languages' => array_values(array_unique($this->languages)) ?: null,
            'qualifications' => $clean($this->qualifications),
            'certifications' => $clean($this->certifications),
            'memberships' => $clean($this->memberships),
            'projects' => $clean($this->projects),
            'contribution' => $clean($this->contribution),
            'fees' => $clean($this->fees),
            'availability' => $this->availability,
            'website' => $clean($this->website),
            'links' => $links ?: null,
        ], Mineral::whereIn('slug', $this->minerals)->pluck('id')->all(), District::whereIn('id', $this->districtIds)->pluck('id')->all());

        $this->dispatch('toast', message: $profile->fresh()->status === ProfileStatus::Published
            ? __('Saved. Your changes are live; our team reviews them.')
            : __('Saved.'));
    }

    public function submit(Profiles $profiles): void
    {
        $this->save($profiles);
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }
        $profiles->submit(auth()->user(), $this->mine());
        $this->dispatch('toast', message: __('Submitted. Our team usually reviews profiles within one working day.'));
    }

    public function withdraw(Profiles $profiles): void
    {
        $profiles->withdraw(auth()->user(), $this->mine());
        $this->dispatch('toast', message: __('Your profile is back to draft and no longer listed.'));
    }

    public function updatedLogo(Auditor $auditor): void
    {
        $profile = $this->mine();
        abort_unless($profile->isCompany(), 403);
        $max = (int) setting('uploads.avatar_mb', 5);
        $this->validate(
            ['logo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:'.$max * 1024, 'dimensions:min_width=96,min_height=96,max_width=10000,max_height=10000']],
            ['logo.max' => __('The logo can be up to :max MB.', ['max' => $max]), 'logo.dimensions' => __('The logo needs to be at least 96 × 96 pixels.')],
        );
        $profile->addMedia(WebpImage::make($this->logo->getRealPath(), 512))->usingFileName(Str::random(40).'.webp')->toMediaCollection('logo');
        $auditor->record('profile.logo_changed', $profile);
        $this->reset('logo');
        $this->dispatch('toast', message: __('Logo saved.'));
    }

    public function removeLogo(Auditor $auditor): void
    {
        $profile = $this->mine();
        $profile->clearMediaCollection('logo');
        $auditor->record('profile.logo_removed', $profile);
    }

    public function updatedWork(Auditor $auditor): void
    {
        $profile = $this->mine();
        $max = (int) setting('uploads.document_mb', 20);
        $this->validate(
            ['work' => ['required', 'file', 'mimes:pdf', 'max:'.$max * 1024]],
            ['work.mimes' => __('Add a PDF.'), 'work.max' => __('The PDF can be up to :max MB.', ['max' => $max])],
        );
        if ($profile->getMedia('work')->count() >= self::MAX_WORK_FILES) {
            $this->addError('work', __('Add up to ').self::MAX_WORK_FILES.__(' files. Remove one first.'));

            return;
        }
        $profile->addMedia($this->work->getRealPath())
            ->usingName(Str::limit(pathinfo($this->work->getClientOriginalName(), PATHINFO_FILENAME), 120, ''))
            ->usingFileName(Str::random(40).'.pdf')->toMediaCollection('work');
        $auditor->record('profile.work_added', $profile);
        if ($profile->status === ProfileStatus::Published) {
            $profile->forceFill(['changed_at' => now()])->save();
        }
        $this->reset('work');
    }

    public function removeWork(int $mediaId, Auditor $auditor): void
    {
        $profile = $this->mine();
        $profile->getMedia('work')->firstWhere('id', $mediaId)?->delete();
        $auditor->record('profile.work_removed', $profile);
    }

    public function editService(int $id): void
    {
        $this->resetValidation();
        $this->editing = $id;
        $s = $id ? $this->mine()->services()->findOrFail($id) : null;
        $decimals = Listing::CURRENCIES[$s?->currency ?? setting('formats.currency')] ?? 2;
        $this->svc = [
            'title' => $s?->title ?? '', 'service_id' => (string) ($s?->service_id ?? ''), 'scope' => $s?->scope ?? '', 'deliverables' => $s?->deliverables ?? '',
            'information_needed' => $s?->information_needed ?? '', 'duration' => $s?->duration ?? '',
            'price' => $s?->price_minor !== null && $s ? (string) ($s->price_minor / 10 ** $decimals) : '', 'currency' => $s?->currency ?? setting('formats.currency'),
        ];
    }

    public function saveService(ProviderServices $services, bool $submit = false): void
    {
        $profile = $this->mine();
        $this->validate([
            'svc.title' => ['required', 'string', 'min:5', 'max:140'],
            'svc.service_id' => ['nullable', Rule::exists('services', 'id')],
            'svc.scope' => ['required', 'string', 'min:40', 'max:5000'],
            'svc.deliverables' => ['required', 'string', 'min:10', 'max:3000'],
            'svc.information_needed' => ['nullable', 'string', 'max:3000'],
            'svc.duration' => ['nullable', 'string', 'max:80'],
            'svc.price' => ['nullable', 'numeric', 'min:0', 'max:100000000000'],
            'svc.currency' => ['required', Rule::in((array) setting('formats.currencies'))],
        ], [
            'svc.title.required' => __('Name the service.'), 'svc.scope.required' => __('Describe what the service covers.'),
            'svc.scope.min' => __('Describe the scope in at least 40 characters.'), 'svc.deliverables.required' => __('Say what the client receives.'),
        ]);
        $price = $this->svc['price'] === '' ? null : (int) round((float) $this->svc['price'] * 10 ** (Listing::CURRENCIES[$this->svc['currency']] ?? 2));
        $service = $services->save(auth()->user(), $profile, $this->editing > 0 ? $profile->services()->findOrFail($this->editing) : null, [
            'title' => trim($this->svc['title']), 'service_id' => $this->svc['service_id'] ?: null, 'scope' => trim($this->svc['scope']),
            'deliverables' => trim($this->svc['deliverables']), 'information_needed' => trim($this->svc['information_needed']) ?: null,
            'duration' => trim($this->svc['duration']) ?: null, 'price_minor' => $price, 'currency' => $price !== null ? $this->svc['currency'] : null,
        ]);
        if ($submit && in_array($service->status, ['draft', 'rejected'], true)) {
            $services->submit(auth()->user(), $service);
        }
        $this->editing = -1;
        $this->dispatch('toast', message: $service->fresh()->status === 'pending' ? __('Saved and sent for review.') : __('Saved.'));
    }

    public function serviceAction(ProviderServices $services, int $id, string $action): void
    {
        $service = $this->mine()->services()->findOrFail($id);
        match ($action) {
            'submit' => $services->submit(auth()->user(), $service),
            'withdraw' => $services->withdraw(auth()->user(), $service),
            'delete' => $services->delete(auth()->user(), $service),
        };
    }

    public function invite(Profiles $profiles): void
    {
        $this->validate(['memberEmail' => ['required', 'email'], 'memberRole' => ['nullable', 'string', 'max:80']], ['memberEmail.required' => __('Enter the email they use on ').config('app.name').'.', 'memberEmail.email' => 'Enter an email address like name@company.com.']);
        $profiles->invite(auth()->user(), $this->mine(), $this->memberEmail, $this->memberRole);
        $this->reset('memberEmail', 'memberRole');
        $this->dispatch('toast', message: __('Invitation sent. They appear on your profile once they accept.'));
    }

    public function removeMember(Profiles $profiles, int $memberId): void
    {
        $profiles->removeMember(auth()->user(), $this->mine(), Profile::findOrFail($memberId));
    }

    public function respond(Profiles $profiles, int $companyId, bool $accept): void
    {
        $profiles->respond(auth()->user(), $this->mine(), Profile::findOrFail($companyId), $accept);
        $this->dispatch('toast', message: $accept ? __('You now appear on their company profile.') : __('Invitation declined.'));
    }

    public function leave(Profiles $profiles, int $companyId): void
    {
        $profiles->removeMember(auth()->user(), Profile::findOrFail($companyId), $this->mine());
        $this->dispatch('toast', message: __('You have left the company profile.'));
    }

    public function render()
    {
        $user = auth()->user();
        $profile = $this->profile()?->load('media', 'owner.media');

        return view('livewire.dashboard.profile-form', [
            'profile' => $profile,
            'mine' => $user->profiles()->pluck('kind')->all(),
            'canCreate' => $user->can('profiles.create'),
            'missing' => $profile ? Profiles::missing($profile) : [],
            'disciplineOptions' => Lists::options($this->listName()) + array_intersect_key(Lists::names($this->listName()), array_flip($this->disciplines)),
            'kinds' => array_filter(Profile::KINDS, fn ($label, $k) => $k !== 'supplier' || $user->can('listings.create'), ARRAY_FILTER_USE_BOTH),
            'allMinerals' => Mineral::orderBy('sort')->get(['name', 'slug']),
            'districtOptions' => District::orderBy('name')->pluck('name', 'id')->all(),
            'members' => $profile?->isCompany() ? $profile->members()->with('owner')->orderByPivot('created_at')->get() : collect(),
            'companies' => $profile && ! $profile->isCompany() ? $profile->companies()->orderByPivot('created_at')->get() : collect(),
            'services' => $profile ? $profile->services()->with('service:id,title')->latest()->get() : collect(),
            'catalogue' => Service::published()->ordered()->pluck('title', 'id')->all(),
            'currencies' => array_combine((array) setting('formats.currencies'), (array) setting('formats.currencies')),
            'inquiries' => $profile ? $profile->inquiries()->whereNotNull('verified_at')->latest()->limit(100)->get() : collect(),
        ]);
    }
}
