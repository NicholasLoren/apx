<?php

namespace App\Livewire\Marketplace;

use App\Models\Listing;
use App\Support\Marketplace\Inquiries;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Propaganistas\LaravelPhone\PhoneNumber;

/** "Contact the seller" on a public listing (FR-44). Spam-throttled per IP and per listing. */
class Enquire extends Component
{
    #[Locked]
    public int $listingId;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $body = '';

    /** Honeypot: people never see this field. */
    public string $website = '';

    public ?string $sent = null;

    public function mount(Listing $listing): void
    {
        $this->listingId = $listing->id;
        if ($user = auth()->user()) {
            $this->name = $user->name;
            $this->email = $user->email;
        }
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'phone:INTERNATIONAL,'.setting('formats.phone_country', 'UG')],
            'body' => ['required', 'string', 'min:20', 'max:2000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Enter your name.',
            'email.required' => 'Enter an email address like name@company.com.',
            'email.email' => 'Enter an email address like name@company.com.',
            'phone.phone' => 'Check the phone number: choose the country, then type the number, like 772 123456.',
            'body.required' => 'Write your question for the seller.',
            'body.min' => 'Tell the seller a little more (at least 20 characters): quantity, delivery, inspection.',
        ];
    }

    public function updated(string $property): void
    {
        if ($property !== 'website') {
            $this->validateOnly($property);
        }
    }

    public function send(Inquiries $inquiries): void
    {
        $listing = Listing::published()->findOrFail($this->listingId);
        if ($listing->owner_id === auth()->id()) {
            $this->addError('body', 'This is your own listing.');

            return;
        }

        $keys = ['enquiry:'.request()->ip(), 'enquiry:'.request()->ip().':'.$listing->id];
        if (RateLimiter::tooManyAttempts($keys[0], 6) || RateLimiter::tooManyAttempts($keys[1], 2)) {
            $this->addError('body', 'Too many enquiries from this connection. Try again in an hour.');

            return;
        }

        $data = $this->validate();
        RateLimiter::hit($keys[0], 3600);
        RateLimiter::hit($keys[1], 3600);

        if ($this->website === '') {
            $inquiries->create($listing, ['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ? (new PhoneNumber($data['phone'], setting('formats.phone_country', 'UG')))->formatE164() : null, 'body' => $data['body']], auth()->user());
        }

        $direct = auth()->user()?->hasVerifiedEmail() && strcasecmp(auth()->user()->email, $data['email']) === 0;
        $this->sent = $direct
            ? 'Sent. The seller has your message and replies to '.$data['email'].'.'
            : 'Almost done: we emailed '.$data['email'].' a link. Open it to send your enquiry to the seller.';
        $this->reset('body');
    }

    public function render()
    {
        return view('livewire.marketplace.enquire');
    }
}
