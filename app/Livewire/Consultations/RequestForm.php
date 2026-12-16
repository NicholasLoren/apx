<?php

namespace App\Livewire\Consultations;

use App\Models\Consultation;
use App\Notifications\ConsultationReceived;
use App\Support\Lists\Lists;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * FR-60: request a consultation. Guests can submit; signed-in users are linked.
 * Staff notification and the lifecycle come with FR-61.
 */
class RequestForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $service = '';

    public string $details = '';

    #[Locked]
    public string $source = 'home';

    public bool $sent = false;

    /** `preselect` picks a service (e.g. from /book?service=…); unknown values are ignored. */
    public function mount(string $source = 'home', ?string $preselect = null): void
    {
        $this->source = $source;
        if (array_key_exists((string) $preselect, Lists::options('services'))) {
            $this->service = $preselect;
        }
        if ($user = auth()->user()) {
            $this->name = $user->name;
            $this->email = $user->email;
        }
    }

    /** A package picked on a service page (FR-12): named at the top of the details, once. */
    #[On('choose-package')]
    public function choosePackage(string $name): void
    {
        $line = 'I am interested in the package “'.Str::limit(trim(strip_tags($name)), 120).'”.';
        $this->sent = false;
        if (! str_contains($this->details, $line)) {
            $this->details = trim($line."\n\n".$this->details);
        }
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'service' => ['required', Rule::in(array_keys(Lists::options('services')))],
            'details' => ['required', 'string', 'min:20', 'max:2000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Enter your name.',
            'email.required' => 'Enter an email address like name@company.com.',
            'email.email' => 'Enter an email address like name@company.com.',
            'service.required' => 'Choose a service.',
            'service.in' => 'Choose a service from the list.',
            'details.required' => 'Tell us a little about the project.',
            'details.min' => 'Tell us a little more (at least 20 characters).',
        ];
    }

    public function updated(string $property): void
    {
        $this->validateOnly($property);
    }

    public function submit(): void
    {
        $key = 'consultation:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('details', 'Too many requests. Please try again in a few minutes.');

            return;
        }

        $data = $this->validate();
        RateLimiter::hit($key, 600);

        $consultation = Consultation::create($data + ['user_id' => auth()->id(), 'source' => $this->source]);
        Notification::send(Consultation::team(), new ConsultationReceived($consultation));

        $this->reset('service', 'details');
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.consultations.request-form', ['services' => Lists::options('services')]);
    }
}
