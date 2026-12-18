<?php

namespace App\Livewire\Experts;

use App\Models\Profile;
use App\Support\Marketplace\Inquiries;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Contact or hire on an expert or company profile (FR-53). Both are stored
 * as enquiries and notify the profile's owner; "hire" shows only while the
 * profile takes new work. Throttled per IP and per profile; a guest confirms
 * their email first, as on listings.
 */
class Contact extends Component
{
    #[Locked]
    public int $profileId;

    public string $intent = 'enquiry';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $body = '';

    /** Honeypot: people never see this field. */
    public string $website = '';

    public ?string $sent = null;

    public function mount(Profile $profile, string $intent = 'enquiry'): void
    {
        $this->profileId = $profile->id;
        $this->intent = $intent === 'hire' && $profile->takesWork() ? 'hire' : 'enquiry';
        if ($user = auth()->user()) {
            $this->name = $user->name;
            $this->email = $user->email;
        }
    }

    protected function rules(): array
    {
        return [
            'intent' => ['required', 'in:enquiry,hire'],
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
            'body.required' => $this->intent === 'hire' ? 'Describe the work.' : 'Write your question.',
            'body.min' => $this->intent === 'hire'
                ? 'Tell them a little more (at least 20 characters): the work, where, and when.'
                : 'Tell them a little more (at least 20 characters).',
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
        $profile = Profile::published()->findOrFail($this->profileId);
        if ($profile->user_id === auth()->id()) {
            $this->addError('body', 'This is your own profile.');

            return;
        }
        if ($this->intent === 'hire' && ! $profile->takesWork()) {
            $this->intent = 'enquiry';
            $this->addError('intent', 'They are not taking new work just now. You can still send a question.');

            return;
        }

        $keys = ['enquiry:'.request()->ip(), 'enquiry:'.request()->ip().':profile:'.$profile->id];
        if (RateLimiter::tooManyAttempts($keys[0], 6) || RateLimiter::tooManyAttempts($keys[1], 2)) {
            $this->addError('body', 'Too many messages from this connection. Try again in an hour.');

            return;
        }

        $data = $this->validate();
        RateLimiter::hit($keys[0], 3600);
        RateLimiter::hit($keys[1], 3600);

        if ($this->website === '') {
            $inquiries->create($profile, [
                'name' => $data['name'], 'email' => $data['email'], 'body' => $data['body'], 'intent' => $data['intent'],
                'phone' => $data['phone'] ? (new PhoneNumber($data['phone'], setting('formats.phone_country', 'UG')))->formatE164() : null,
            ], auth()->user());
        }

        $direct = auth()->user()?->hasVerifiedEmail() && strcasecmp(auth()->user()->email, $data['email']) === 0;
        $who = $profile->isCompany() ? 'The company' : 'They';
        $this->sent = $direct
            ? "Sent. {$who} have your message and reply to {$data['email']}."
            : 'Almost done: we emailed '.$data['email'].' a link. Open it to send your message.';
        $this->reset('body');
    }

    public function render()
    {
        $profile = Profile::findOrFail($this->profileId);

        return view('livewire.experts.contact', ['profile' => $profile, 'takesWork' => $profile->takesWork()]);
    }
}
