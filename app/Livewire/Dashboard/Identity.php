<?php

namespace App\Livewire\Dashboard;

use App\Models\KycCheck;
use App\Support\Identity\Kyc;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Dashboard → Verify your identity (FR-112): send a check, see its status and the reason, skip for now. */
class Identity extends Component
{
    use WithFileUploads;

    public string $kind = 'person';

    public string $legalName = '';

    public string $idType = 'national-id';

    public string $idExpiresOn = '';

    public string $addressType = 'bank-statement';

    public string $addressDated = '';

    public string $companyName = '';

    public string $registrationNumber = '';

    public string $licenceNumber = '';

    public $selfie = null;

    public $identity = null;

    public $address = null;

    public $registration = null;

    public function mount(): void
    {
        $this->legalName = auth()->user()->name;
    }

    public function submit(Kyc $kyc): void
    {
        $max = (int) setting('uploads.document_mb', 20) * 1024;
        $doc = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.$max];
        $this->validate([
            'kind' => ['required', Rule::in(['person', 'company'])],
            'legalName' => ['required', 'string', 'min:3', 'max:160'],
            'idType' => ['required', Rule::in(array_keys(KycCheck::ID_TYPES))],
            'idExpiresOn' => ['nullable', 'date'],
            'addressType' => ['required', Rule::in(array_keys(KycCheck::ADDRESS_TYPES))],
            'addressDated' => ['required', 'date'],
            'companyName' => [Rule::requiredIf($this->kind === 'company'), 'nullable', 'string', 'max:160'],
            'registrationNumber' => [Rule::requiredIf($this->kind === 'company'), 'nullable', 'string', 'max:60'],
            'licenceNumber' => ['nullable', 'string', 'max:60'],
            'selfie' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$max],
            'identity' => ['required', ...array_slice($doc, 1)],
            'address' => ['required', ...array_slice($doc, 1)],
            'registration' => [Rule::requiredIf($this->kind === 'company'), ...$doc],
        ], [
            'legalName.required' => __('Enter your name as it is on the document.'),
            'addressDated.required' => __('Enter the date on the proof of address.'),
            'selfie.required' => __('Add a selfie: a clear photo of your face.'),
            'identity.required' => __('Add a photo or scan of your identity document.'),
            'address.required' => __('Add your proof of address.'),
            'registration.required' => __('Add the company\'s registration certificate.'),
            'companyName.required' => __('Enter the registered company name.'),
            'registrationNumber.required' => __('Enter the company registration number.'),
            '*.mimes' => __('Use a photo (JPEG, PNG, WebP) or a PDF.'),
        ]);
        $kyc->submit(auth()->user(), [
            'kind' => $this->kind, 'legal_name' => $this->legalName, 'id_type' => $this->idType, 'id_expires_on' => $this->idExpiresOn ?: null,
            'address_type' => $this->addressType, 'address_dated' => $this->addressDated, 'company_name' => $this->companyName,
            'registration_number' => $this->registrationNumber, 'licence_number' => $this->licenceNumber,
        ], array_filter(['selfie' => $this->selfie, 'identity' => $this->identity, 'address' => $this->address, 'registration' => $this->kind === 'company' ? $this->registration : null]));
        $this->reset('selfie', 'identity', 'address', 'registration');
        $this->dispatch('toast', message: __('Sent. Our team checks it, usually within one working day.'));
    }

    public function skip(Kyc $kyc)
    {
        $kyc->skip(auth()->user());

        return $this->redirectRoute('dashboard', navigate: true);
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.dashboard.identity', [
            'open' => Kyc::open(), 'enforced' => Kyc::enforced(), 'latest' => Kyc::latest($user), 'verified' => $user->identity_verified_at,
        ]);
    }
}
