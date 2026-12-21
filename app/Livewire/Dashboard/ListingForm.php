<?php

namespace App\Livewire\Dashboard;

use App\Enums\ListingIntent;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Mineral;
use App\Support\Auditor;
use App\Support\GlbFile;
use App\Support\Lists\Lists;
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

    public string $currency = '';

    public string $unit = 't';

    // Offer terms (FR-48), for types that can be ordered.
    public string $quantity = '';

    public string $minOrder = '';

    public string $maxOrder = '';

    public bool $negotiable = false;

    public array $paymentMethods = [];

    public array $fulfilment = [];

    public string $fulfilmentNote = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    /** Photos from the image editor (x-ui.image-upload); each batch is added to $photos. */
    public array $incoming = [];

    public $video = null;

    /** A 3D model (.glb), checked by App\Support\GlbFile. */
    public $model3d = null;

    public array $documents = [];

    public bool $documentsSensitive = false;

    /** FR-49: what the files being added are. */
    public string $documentKind = 'other';

    public ?string $notice = null;

    public function mount(?Listing $listing = null): void
    {
        $user = auth()->user();

        if (! $listing?->exists) {
            abort_unless($user->can('listings.create'), 403);
            $this->type = (string) array_key_first(Lists::options('listing-types'));
            $this->currency = setting('formats.currency');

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
            'currency' => $listing->currency ?? setting('formats.currency'),
            'unit' => $listing->price_unit ?? 't',
            'quantity' => $this->plain($listing->quantity),
            'minOrder' => $this->plain($listing->min_order),
            'maxOrder' => $this->plain($listing->max_order),
            'negotiable' => (bool) $listing->negotiable,
            'paymentMethods' => $listing->payment_methods ?? [],
            'fulfilment' => $listing->fulfilment ?? [],
            'fulfilmentNote' => (string) $listing->fulfilment_note,
        ]);
    }

    private function plain(?float $value): string
    {
        return $value === null ? '' : rtrim(rtrim(sprintf('%.3f', $value), '0'), '.');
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
        $fields = Listing::fieldsFor($this->type, $this->minerals);
        $previous = $this->listing();

        return [
            'type' => ['required', Rule::in(array_keys(Lists::options('listing-types', $this->listing()?->type?->slug)))],
            'title' => ['required', 'string', 'min:10', 'max:120'],
            'body' => ['nullable', 'string', 'max:10000'],
            'intents' => ['array'],
            'intents.*' => [Rule::enum(ListingIntent::class)],
            'minerals' => ['array', 'max:6'],
            'minerals.*' => [Rule::exists('minerals', 'slug')],
            'district' => ['nullable', Rule::exists('districts', 'slug')],
            'specs' => ['array'],
            ...collect($fields)->mapWithKeys(fn ($f, $key) => ["specs.{$key}" => match ($f[1]) {
                'number' => ['nullable', 'numeric', 'min:0', in_array($key, ['moisture', 'purity'], true) ? 'max:100' : ($key === 'year' ? 'max:'.now()->year : 'max:100000000')],
                'date' => ['nullable', 'date', 'before_or_equal:today'],
                'select' => ['nullable', Rule::in(array_keys(Listing::fieldOptions($f) + array_filter([(string) ($previous?->specs[$key] ?? '') => true])))],
                default => ['nullable', 'string', 'max:120'],
            }])->all(),
            'quantity' => ['nullable', 'numeric', 'gt:0', 'max:1000000000'],
            'minOrder' => ['nullable', 'numeric', 'gt:0', 'max:1000000000', ...(is_numeric($this->maxOrder) ? ['lte:maxOrder'] : []), ...(is_numeric($this->quantity) ? ['lte:quantity'] : [])],
            'maxOrder' => ['nullable', 'numeric', 'gt:0', 'max:1000000000', ...(is_numeric($this->quantity) ? ['lte:quantity'] : [])],
            'negotiable' => ['boolean'],
            'paymentMethods' => ['array'],
            'paymentMethods.*' => [Rule::in(array_keys(Lists::options('payment-methods') + array_flip($previous?->payment_methods ?? [])))],
            'fulfilment' => ['array'],
            'fulfilment.*' => [Rule::in(array_keys(Listing::FULFILMENT))],
            'fulfilmentNote' => ['nullable', 'string', 'max:500'],
            'priceMode' => ['required', 'in:fixed,offers'],
            'amount' => ['nullable', 'required_if:priceMode,fixed', 'numeric', 'min:0', 'max:1000000000000'],
            // A listing keeps a currency that was offered when it was priced.
            'currency' => ['required', Rule::in(array_unique([...setting('formats.currencies'), ...($this->listing()?->currency ? [$this->listing()->currency] : [])]))],
            'unit' => ['required', Rule::in(array_keys(Lists::options('units', $this->listing()?->price_unit)))],
            'photos' => ['array', 'max:'.setting('uploads.photos_max')],
            'photos.*' => ['image', 'mimes:jpeg,png,webp', 'max:'.setting('uploads.photo_mb') * 1024, 'dimensions:min_width='.setting('uploads.photo_min_width').',min_height='.setting('uploads.photo_min_height').',max_width=10000,max_height=10000'], // a tiny file can decode to gigabytes
            'video' => ['nullable', 'file', 'mimetypes:video/mp4', 'max:'.setting('uploads.video_mb') * 1024],
            'model3d' => ['nullable', 'file', 'extensions:glb', 'max:'.setting('uploads.model_mb') * 1024, function (string $attribute, $value, \Closure $fail) {
                if ($value && ($problem = GlbFile::problem($value->getRealPath()))) {
                    $fail($problem);
                }
            }],
            'documents' => ['array', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.setting('uploads.document_mb') * 1024],
        ];
    }

    protected function messages(): array
    {
        return [
            'title.min' => __('Use at least 10 characters, for example "Cassiterite tailings, 120 t".'),
            'minOrder.lte' => __('The smallest order cannot be more than the largest order or the quantity available.'),
            'maxOrder.lte' => __('The largest order cannot be more than the quantity available.'),
            'amount.required_if' => __('Enter the price, or choose "Offers".'),
            'photos.*.dimensions' => __('Each photo needs to be between ').setting('uploads.photo_min_width').' × '.setting('uploads.photo_min_height').__(' and 10,000 × 10,000 pixels.'),
            'photos.*.max' => __('Each photo can be up to ').setting('uploads.photo_mb').' MB.',
            'video.max' => __('The video can be up to ').setting('uploads.video_mb').' MB.',
            'model3d.extensions' => __('Upload the 3D model as a .glb file (binary glTF).'),
            'model3d.max' => __('The 3D model can be up to ').setting('uploads.model_mb').' MB.',
            'documents.*.max' => __('Each report can be up to ').setting('uploads.document_mb').' MB.',
        ];
    }

    public function updatedType(): void
    {
        $this->specs = array_intersect_key($this->specs, Listing::fieldsFor($this->type, $this->minerals));
    }

    /** Pause a live offer: it stays public but takes no new orders (FR-48). */
    public function pause(Auditor $auditor): void
    {
        $listing = $this->listing();
        abort_unless($listing?->isPublic() && $listing->paused_at === null, 403);
        $listing->forceFill(['paused_at' => now()])->save();
        $auditor->record('listing.paused', $listing);
        $this->notice = __('Paused. The listing stays public but takes no new orders until you resume it.');
    }

    public function resume(Auditor $auditor): void
    {
        $listing = $this->listing();
        abort_unless($listing?->isPublic() && $listing->paused_at !== null, 403);
        $listing->forceFill(['paused_at' => null])->save();
        $auditor->record('listing.resumed', $listing);
        $this->notice = __('Taking orders again.');
    }

    public function save(Auditor $auditor): void
    {
        $this->persist($auditor);
        $this->notice = __('Draft saved.');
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
        $this->notice = __('The listing is back to draft and no longer public. Edit it, then submit it again.');
    }

    /** The editor uploads into $incoming; keep earlier unsaved photos and check the new ones at once. */
    public function updatedIncoming(): void
    {
        $this->photos = array_values([...$this->photos, ...$this->incoming]);
        $this->incoming = [];
        $this->validateOnly('photos');
        $this->validateOnly('photos.*');
    }

    /** A new currency may have fewer decimals (USD 12.5 → UGX 13): keep the amount shown and saved the same. */
    public function updatedCurrency(): void
    {
        if (is_numeric($this->amount) && isset(Listing::CURRENCIES[$this->currency])) {
            $this->amount = (string) round((float) $this->amount, Listing::CURRENCIES[$this->currency]);
        }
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

    public function setDocumentKind(int $mediaId, string $kind): void
    {
        $listing = $this->listing();
        abort_unless($listing && $listing->status->editable(), 403);
        abort_unless(array_key_exists($kind, Lists::names('document-kinds')), 422);
        $media = $listing->getMedia('documents')->firstWhere('id', $mediaId) ?? abort(404);
        $media->setCustomProperty('kind', $kind)->save();
    }

    public function makeCover(int $mediaId): void
    {
        $listing = $this->listing();
        abort_unless($listing && $listing->status->editable(), 403);
        $ids = $listing->getMedia('images')->pluck('id')->reject(fn ($id) => $id === $mediaId)->prepend($mediaId)->all();
        Media::setNewOrder($ids);
    }

    private function number(mixed $value): ?float
    {
        return is_numeric($value) ? round((float) $value, 3) : null;
    }

    private function persist(Auditor $auditor): Listing
    {
        $user = auth()->user();
        $listing = $this->listing();
        abort_unless($listing || $user->can('listings.create'), 403); // checked again: rights can change while the form is open
        if ($listing && ! $listing->status->editable()) {
            abort(403, 'Withdraw the listing before editing it.');
        }
        $data = $this->validate();
        $orderable = in_array($data['type'], Listing::ORDERABLE, true);

        $existingImages = $listing?->getMedia('images')->count() ?? 0;
        if ($existingImages + count($this->photos) > setting('uploads.photos_max')) {
            throw ValidationException::withMessages(['photos' => __('A listing can have up to ').setting('uploads.photos_max').__(' photos. Remove some first.')]);
        }

        $decimals = Listing::CURRENCIES[$data['currency']];
        $values = [
            'listing_type_id' => ListingType::where('slug', $data['type'])->value('id'),
            'district_id' => $data['district'] ? District::where('slug', $data['district'])->value('id') : null,
            'title' => trim($data['title']),
            'body' => trim((string) $data['body']),
            'specs' => array_filter(array_intersect_key($data['specs'] ?? [], Listing::fieldsFor($data['type'], $data['minerals'] ?? [])), 'filled'),
            'price_minor' => $data['priceMode'] === 'fixed' ? (int) round((float) $data['amount'] * (10 ** $decimals)) : null,
            'currency' => $data['priceMode'] === 'fixed' || $orderable ? $data['currency'] : null,
            // Orderable listings keep their unit unpriced too: quantities and orders are in it.
            'price_unit' => $data['priceMode'] === 'fixed' || $orderable ? $data['unit'] : null,
        ];
        $values += $orderable ? [
            'quantity' => $this->number($data['quantity']),
            'min_order' => $this->number($data['minOrder']),
            'max_order' => $this->number($data['maxOrder']),
            'negotiable' => $data['priceMode'] === 'fixed' && $data['negotiable'],
            'payment_methods' => array_values(array_unique($data['paymentMethods'] ?? [])) ?: null,
            'fulfilment' => array_values(array_unique($data['fulfilment'] ?? [])) ?: null,
            'fulfilment_note' => trim((string) $data['fulfilmentNote']) ?: null,
        ] : ['quantity' => null, 'min_order' => null, 'max_order' => null, 'negotiable' => false, 'payment_methods' => null, 'fulfilment' => null, 'fulfilment_note' => null];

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
                ->withCustomProperties(['sensitive' => $this->documentsSensitive, 'kind' => array_key_exists($this->documentKind, Lists::names('document-kinds')) ? $this->documentKind : 'other'])->toMediaCollection('documents');
        }
        $this->reset('photos', 'video', 'model3d', 'documents');

        return $listing->refresh();
    }

    public function render()
    {
        $listing = $this->listing();

        return view('livewire.dashboard.listing-form', [
            'listing' => $listing,
            'documentKinds' => Lists::options('document-kinds', 'other'),
            'requiredDocuments' => $this->type !== '' ? (ListingType::where('slug', $this->type)->first()?->required_documents ?? []) : [],
            'types' => collect(Lists::options('listing-types', $this->listing()?->type?->slug)),
            'units' => Lists::options('units', $this->listing()?->price_unit),
            'allMinerals' => Mineral::orderBy('sort')->get(['slug', 'name']),
            'districts' => District::orderBy('name')->get(['slug', 'name', 'region'])->groupBy(fn ($d) => $d->region?->label() ?? 'Other'),
            'fields' => Listing::fieldsFor($this->type, $this->minerals),
            'orderable' => in_array($this->type, Listing::ORDERABLE, true),
            'paymentOptions' => Lists::options('payment-methods'),
            'missing' => $listing ? Listings::missing($listing) : [__('a first save')],
            'editable' => ! $listing || $listing->status->editable(),
            'inquiries' => $listing ? $listing->inquiries()->whereNotNull('verified_at')->latest()->limit(20)->get() : collect(),
        ]);
    }
}
