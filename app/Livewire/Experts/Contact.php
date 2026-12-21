<?php

namespace App\Livewire\Experts;

use App\Models\Profile;
use App\Support\Marketplace\Inquiries;
use App\Support\Work\ServiceOrders;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Contact or hire on an expert or company profile (FR-53). A question is an
 * enquiry (a guest confirms their email first, as on listings). Hiring needs
 * an account and opens a service order (FR-70) that goes to the profile's
 * owner to accept; it shows only while the profile takes new work.
 * Throttled per IP and per profile.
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

    public string $title = '';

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
            'name.required' => __('Enter your name.'),
            'email.required' => 'Enter an email address like name@company.com.',
            'email.email' => 'Enter an email address like name@company.com.',
            'phone.phone' => __('Check the phone number: choose the country, then type the number, like 772 123456.'),
            'body.required' => $this->intent === 'hire' ? __('Describe the work.') : __('Write your question.'),
            'body.min' => $this->intent === 'hire'
                ? __('Tell them a little more (at least 20 characters): the work, where, and when.')
                : __('Tell them a little more (at least 20 characters).'),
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
            $this->addError('body', __('This is your own profile.'));

            return;
        }
        if ($this->intent === 'hire' && ! $profile->takesWork()) {
            $this->intent = 'enquiry';
            $this->addError('intent', __('They are not taking new work just now. You can still send a question.'));

            return;
        }

        $keys = ['enquiry:'.request()->ip(), 'enquiry:'.request()->ip().':profile:'.$profile->id];
        if (RateLimiter::tooManyAttempts($keys[0], 6) || RateLimiter::tooManyAttempts($keys[1], 2)) {
            $this->addError('body', __('Too many messages from this connection. Try again in an hour.'));

            return;
        }

        if ($this->intent === 'hire') {
            $this->hire($profile, $keys);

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
        $who = $profile->isCompany() ? __('The company') : __('They');
        $this->sent = $direct
            ? __('Sent. :who have your message and reply to :email.', ['who' => $who, 'email' => $data['email']])
            : __('Almost done: we emailed ').$data['email'].__(' a link. Open it to send your message.');
        $this->reset('body');
    }

    /** Hiring opens a service order for the profile's owner to accept. */
    private function hire(Profile $profile, array $keys)
    {
        $user = auth()->user();
        abort_unless($user && $user->can('service-orders.create'), 403);
        $this->validate(['title' => ['required', 'string', 'min:5', 'max:160'], 'body' => ['required', 'string', 'min:20', 'max:10000']],
            ['title.required' => __('Give the work a short title.'), 'title.min' => __('Give the work a short title (at least 5 characters).')] + $this->messages());
        RateLimiter::hit($keys[0], 3600);
        RateLimiter::hit($keys[1], 3600);
        $order = app(ServiceOrders::class)->hire($user, $profile, $this->title, $this->body);
        session()->flash('toast', "Hire request {$order->reference} sent to {$profile->name}. You are told when they accept.");

        return $this->redirectRoute('dashboard.service-orders.show', $order);
    }

    public function render()
    {
        $profile = Profile::findOrFail($this->profileId);

        return view('livewire.experts.contact', ['profile' => $profile, 'takesWork' => $profile->takesWork()]);
    }
}
