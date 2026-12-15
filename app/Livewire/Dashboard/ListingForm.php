<?php

namespace App\Livewire\Dashboard;

use App\Enums\ListingIntent;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Mineral;
use App\Support\Auditor;
use App\Support\GlbFile;
use App\Support\Marketplace\Listings;
use App\Support\WebpImage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Create and edit a listing (FR-41, FR-42). Drafts save at any time; submit
 * sends it to moderation once the checklist is complete. Owners edit drafts
 * and rejected listings; a live one is withdrawn to draft first.
 */
class ListingForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $listingId = null;

    public string $type = '';

    public string $title = '';

    public string $body = '';

    public array $intents = [];

    public array $minerals = [];

    public string $district = '';

    public array $specs = [];

    public string $priceMode = 'fixed';

    public string $amount = '';

    public string $currency = 'USD';

    public string $unit = 't';

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    /** Photos from the image editor (x-ui.image-upload); each batch is added to $photos. */
    public array $incoming = [];

    public $video = null;

    /** A 3D model (.glb), checked by App\Support\GlbFile. */
    public $model3d = null;

    public array $documents = [];

    public bool $documentsSensitive = false;

    public ?string $notice = null;

    public function mount(?Listing $listing = null): void
    {
        $user = auth()->user();

        if (! $listing?->exists) {
            abort_unless($user->can('listings.create'), 403);
            $this->type = (string) ListingType::orderBy('sort')->value('slug');

            return;
        }

        abort_unless($user->mayOn('listings.update', $listing, 'owner_id'), 403);
        $this->listingId = $listing->id;
        $this->fill([
            'type' => $listing->type->slug,
            'title' => $listing->title,
            'body' => $listing->body,
            'intents' => array_map(fn ($i) => $i->value, $listing->intents()),
            'minerals' => $listing->minerals->pluck('slug')->all(),
            'district' => $listing->district?->slug ?? '',
            'specs' => $listing->specs ?? [],
            'priceMode' => $listing->price_minor === null ? 'offers' : 'fixed',
            'amount' => $listing->price_minor === null ? '' : (string) ($listing->price_minor / (10 ** (Listing::CURRENCIES[$listing->currency] ?? 2))),
            'currency' => $listing->currency ?? 'USD',
            'unit' => $listing->price_unit ?? 't',
        ]);
    }

    private function listing(): ?Listing
    {
        if (! $this->listingId) {
            return null;
        }
        $listing = Listing::with('type', 'minerals', 'intentRows', 'media')->findOrFail($this->listingId);
        abort_unless(auth()->user()->mayOn('listings.update', $listing, 'owner_id'), 403);

        return $listing;
    }

    protected function rules(): array
    {
        $fields = Listing::FIELDS[$this->type] ?? [];

        return [
            'type' => ['required', Rule::exists('listing_types', 'slug')],
            'title' => ['required', 'string', 'min:10', 'max:120'],
            'body' => ['nullable', 'string', 'max:10000'],
            'intents' => ['array'],
            'intents.*' => [Rule::enum(ListingIntent::class)],
            'minerals' => ['array', 'max:6'],
            'minerals.*' => [Rule::exists('minerals', 'slug')],
            'district' => ['nullable', Rule::exists('districts', 'slug')],
            'specs' => ['array'],
            ...collect($fields)->mapWithKeys(fn ($f, $key) => ["specs.{$key}" => $f[1] === 'number' ? ['nullable', 'numeric', 'min:0', 'max:100000000'] : ['nullable', 'string', 'max:120']])->all(),
            'priceMode' => ['required', 'in:fixed,offers'],
            'amount' => ['nullable', 'required_if:priceMode,fixed', 'numeric', 'min:0', 'max:1000000000000'],
            'currency' => ['required', Rule::in(array_keys(Listing::CURRENCIES))],
            'unit' => ['required', Rule::in(array_keys(Listing::UNITS))],
            'photos' => ['array', 'max:'.Listing::MAX_IMAGES],
            'photos.*' => ['image', 'mimes:jpeg,png,webp', 'max:10240', 'dimensions:min_width=640,min_height=480'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4', 'max:51200'],
            'model3d' => ['nullable', 'file', 'extensions:glb', 'max:'.GlbFile::MAX_KB, function (string $attribute, $value, \Closure $fail) {
                if ($value && ($problem = GlbFile::problem($value->getRealPath()))) {
                    $fail($problem);
                }
            }],
            'documents' => ['array', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:20480'],
        ];
    }

    protected function messages(): array
    {
        return [
            'title.min' => 'Use at least 10 characters, for example "Cassiterite tailings, 120 t".',
            'amount.required_if' => 'Enter the price, or choose "Offers".',
            'photos.*.dimensions' => 'Each photo needs to be at least 640 × 480 pixels.',
            'photos.*.max' => 'Each photo can be up to 10 MB.',
            'video.max' => 'The video can be up to 50 MB.',
            'model3d.extensions' => 'Upload the 3D model as a .glb file (binary glTF).',
            'model3d.max' => 'The 3D model can be up to 25 MB.',
            'documents.*.max' => 'Each report can be up to 20 MB.',
        ];
    }

    public function updatedType(): void
    {
        $this->specs = array_intersect_key($this->specs, Listing::FIELDS[$this->type] ?? []);
    }

    public function save(Auditor $auditor): void
    {
        $this->persist($auditor);
        $this->notice = 'Draft saved.';
    }

    public function submit(Auditor $auditor, Listings $listings): void
    {
        $listing = $this->persist($auditor);
        $listings->submit(auth()->user(), $listing);

        session()->flash('status', "\"{$listing->title}\" is with our moderators. You'll get an email when it is live, usually within one working day.");
        $this->redirectRoute('dashboard.listings', navigate: false);
    }

    public function withdraw(Listings $listings): void
    {
        $listings->withdraw(auth()->user(), $this->listing());
        $this->notice = 'The listing is back to draft and no longer public. Edit it, then submit it again.';
    }

    /** The editor uploads into $incoming; keep earlier unsaved photos and check the new ones at once. */
    public function updatedIncoming(): void
    {
        $this->photos = array_values([...$this->photos, ...$this->incoming]);
        $this->incoming = [];
        $this->validateOnly('photos');
        $this->validateOnly('photos.*');
    }

    /** Check a 3D model as soon as it arrives, so problems show before saving. */
    public function updatedModel3d(): void
    {
        $this->validateOnly('model3d');
    }

    /** Drop a photo that was added but not saved yet. */
    public function removePending(int $index): void
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
        $this->resetValidation('photos.*');
    }

    public function removeMedia(int $mediaId, Auditor $auditor): void
    {
        $listing = $this->listing();
        abort_unless($listing && $listing->status->editable(), 403);
        $media = $listing->media()->findOrFail($mediaId);
        $media->delete();
        $auditor->record('listing.media_removed', $listing, ['file' => $media->file_name]);
    }

    public function toggleSensitive(int $mediaId): void
    {
        $listing = $this->listing();
        abort_unless($listing && $listing->status->editable(), 403);
        $media = $listing->getMedia('documents')->firstWhere('id', $mediaId) ?? abort(404);
        $media->setCustomProperty('sensitive', ! $media->getCustomProperty('sensitive', false))->save();
    }

    public function makeCover(int $mediaId): void
    {
        $listing = $this->listing();
        abort_unless($listing && $listing->status->editable(), 403);
        $ids = $listing->getMedia('images')->pluck('id')->reject(fn ($id) => $id === $mediaId)->prepend($mediaId)->all();
        Media::setNewOrder($ids);
    }

    private function persist(Auditor $auditor): Listing
    {
        $user = auth()->user();
        $listing = $this->listing();
        if ($listing && ! $listing->status->editable()) {
            abort(403, 'Withdraw the listing before editing it.');
        }
        $data = $this->validate();

        $existingImages = $listing?->getMedia('images')->count() ?? 0;
        if ($existingImages + count($this->photos) > Listing::MAX_IMAGES) {
            throw ValidationException::withMessages(['photos' => 'A listing can have up to '.Listing::MAX_IMAGES.' photos. Remove some first.']);
        }

        $decimals = Listing::CURRENCIES[$data['currency']];
        $values = [
            'listing_type_id' => ListingType::where('slug', $data['type'])->value('id'),
            'district_id' => $data['district'] ? District::where('slug', $data['district'])->value('id') : null,
            'title' => trim($data['title']),
            'body' => trim((string) $data['body']),
            'specs' => array_filter(array_intersect_key($data['specs'] ?? [], Listing::FIELDS[$data['type']] ?? []), 'filled'),
            'price_minor' => $data['priceMode'] === 'fixed' ? (int) round((float) $data['amount'] * (10 ** $decimals)) : null,
            'currency' => $data['priceMode'] === 'fixed' ? $data['currency'] : null,
            'price_unit' => $data['priceMode'] === 'fixed' ? $data['unit'] : null,
        ];

        if ($listing) {
            $listing->update($values);
        } else {
            $listing = Listing::create($values + ['owner_id' => $user->id]);
            $this->listingId = $listing->id;
            $auditor->record('listing.created', $listing);
        }

        $listing->syncIntents($data['intents'] ?? []);
        $listing->minerals()->sync(Mineral::whereIn('slug', $data['minerals'] ?? [])->pluck('id'));

        foreach ($this->photos as $photo) {
            $listing->addMedia(WebpImage::make($photo->getRealPath()))->usingFileName(Str::random(40).'.webp')
                ->usingName(pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME))->toMediaCollection('images');
        }
        if ($this->video) {
            $listing->addMedia($this->video->getRealPath())->usingFileName($this->video->hashName())->toMediaCollection('video');
        }
        if ($this->model3d) {
            $listing->addMedia($this->model3d->getRealPath())->usingFileName(Str::random(40).'.glb')
                ->usingName(pathinfo($this->model3d->getClientOriginalName(), PATHINFO_FILENAME))->toMediaCollection('model');
        }
        foreach ($this->documents as $doc) {
            $listing->addMedia($doc->getRealPath())->usingFileName($doc->hashName())
                ->usingName(pathinfo($doc->getClientOriginalName(), PATHINFO_FILENAME))
                ->withCustomProperties(['sensitive' => $this->documentsSensitive])->toMediaCollection('documents');
        }
        $this->reset('photos', 'video', 'model3d', 'documents');

        return $listing->refresh();
    }

    public function render()
    {
        $listing = $this->listing();

        return view('livewire.dashboard.listing-form', [
            'listing' => $listing,
            'types' => ListingType::orderBy('sort')->pluck('name', 'slug'),
            'allMinerals' => Mineral::orderBy('sort')->get(['slug', 'name']),
            'districts' => District::orderBy('name')->get(['slug', 'name', 'region'])->groupBy(fn ($d) => $d->region?->label() ?? 'Other'),
            'fields' => Listing::FIELDS[$this->type] ?? [],
            'missing' => $listing ? Listings::missing($listing) : ['a first save'],
            'editable' => ! $listing || $listing->status->editable(),
            'inquiries' => $listing ? $listing->inquiries()->whereNotNull('verified_at')->latest()->limit(20)->get() : collect(),
        ]);
    }
}
