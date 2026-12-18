<?php

namespace App\Livewire\Consultations;

use App\Enums\MeetingMode;
use App\Models\Consultation;
use App\Models\District;
use App\Notifications\ConsultationReceived;
use App\Support\Lists\Lists;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * FR-60, FR-63: request a consultation, with the professional, time and place
 * the client would like. Guests can submit; signed-in users are linked. The
 * time is a request: only the one the team books (FR-61) is fixed.
 */
class RequestForm extends Component
{
    /** Start times offered, in the display timezone (Settings). */
    public const TIMES = ['08:00', '09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];

    /** How far ahead someone can ask for. */
    public const MONTHS_AHEAD = 6;

    public string $name = '';

    public string $email = '';

    public string $service = '';

    /** Optional: empty means "advise me". */
    public string $expert = '';

    public string $details = '';

    public string $date = '';

    public string $time = '';

    public string $mode = 'virtual';

    public string $district = '';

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
            'expert' => ['nullable', Rule::in(array_keys(Lists::options('experts')))],
            'details' => ['required', 'string', 'min:20', 'max:2000'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->firstDay(), 'before_or_equal:'.$this->lastDay()],
            'time' => ['required', Rule::in(self::TIMES)],
            'mode' => ['required', Rule::enum(MeetingMode::class)],
            'district' => ['nullable', 'required_if:mode,'.MeetingMode::InPerson->value, Rule::exists('districts', 'slug')],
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
            'expert.in' => 'Choose a professional from the list.',
            'date.required' => 'Choose a date.',
            'date.date_format' => 'Choose a date.',
            'date.after_or_equal' => 'Choose a date from tomorrow.',
            'date.before_or_equal' => 'Choose a date within the next '.self::MONTHS_AHEAD.' months.',
            'time.required' => 'Choose a time.',
            'time.in' => 'Choose a time from the list.',
            'district.required_if' => 'Choose the district for the meeting.',
            'district.exists' => 'Choose a district from the list.',
        ];
    }

    private function firstDay(): string
    {
        return now(setting('formats.timezone'))->addDay()->toDateString();
    }

    private function lastDay(): string
    {
        return now(setting('formats.timezone'))->addMonthsNoOverflow(self::MONTHS_AHEAD)->toDateString();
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

        $consultation = Consultation::create([
            'user_id' => auth()->id(),
            'name' => $data['name'],
            'email' => $data['email'],
            'service' => $data['service'],
            'expert' => $data['expert'] ?: null,
            'details' => $data['details'],
            'preferred_at' => Carbon::parse($data['date'].' '.$data['time'], setting('formats.timezone'))->utc(),
            'mode' => $data['mode'],
            'district_id' => $data['mode'] === MeetingMode::InPerson->value ? District::where('slug', $data['district'])->value('id') : null,
            'fee_shown' => setting('general.consultation_fee') ?: null,
            'source' => $this->source,
        ]);
        Notification::send(Consultation::team(), new ConsultationReceived($consultation));

        $this->reset('service', 'expert', 'details', 'date', 'time', 'mode', 'district');
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.consultations.request-form', [
            'services' => Lists::options('services'),
            'experts' => Lists::options('experts'),
            'districts' => $this->mode === MeetingMode::InPerson->value ? District::orderBy('name')->pluck('name', 'slug')->all() : [],
            'fee' => setting('general.consultation_fee'),
            'firstDay' => $this->firstDay(),
            'lastDay' => $this->lastDay(),
        ]);
    }
}
