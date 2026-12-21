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
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * FR-60, FR-63: request a consultation, with the professional, time and place
 * the client would like. Guests can submit; signed-in users are linked. The
 * time is a request: only the one the team books (FR-61) is fixed. A phone
 * number and files (reports, licences, photos) are optional.
 */
class RequestForm extends Component
{
    use WithFileUploads;

    /** Files one request can carry. */
    public const MAX_FILES = 5;

    /** Start times offered, in the display timezone (Settings). */
    public const TIMES = ['08:00', '09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];

    /** How far ahead someone can ask for. */
    public const MONTHS_AHEAD = 6;

    public string $name = '';

    public string $email = '';

    /** Optional; one international number from the phone input. */
    public string $phone = '';

    /** @var list<TemporaryUploadedFile> */
    public array $files = [];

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
        $line = __('I am interested in the package “').Str::limit(trim(strip_tags($name)), 120).'”.';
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
            'phone' => ['nullable', 'string', 'max:30', 'phone:INTERNATIONAL,'.setting('formats.phone_country', 'UG')],
            'files' => ['array', 'max:'.self::MAX_FILES],
            'files.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:'.setting('uploads.document_mb') * 1024],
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
            'name.required' => __('Enter your name.'),
            'email.required' => 'Enter an email address like name@company.com.',
            'email.email' => 'Enter an email address like name@company.com.',
            'phone.phone' => __('Check the phone number: choose the country, then type the number, like 772 123456.'),
            'files.max' => __('Attach up to ').self::MAX_FILES.' files.',
            'files.*.mimes' => __('Attach PDFs or photos (JPEG, PNG or WebP).'),
            'files.*.max' => __('Each file can be up to ').setting('uploads.document_mb').' MB.',
            'service.required' => __('Choose a service.'),
            'service.in' => __('Choose a service from the list.'),
            'details.required' => __('Tell us a little about the project.'),
            'details.min' => __('Tell us a little more (at least 20 characters).'),
            'expert.in' => __('Choose a professional from the list.'),
            'date.required' => __('Choose a date.'),
            'date.date_format' => __('Choose a date.'),
            'date.after_or_equal' => __('Choose a date from tomorrow.'),
            'date.before_or_equal' => __('Choose a date within the next ').self::MONTHS_AHEAD.' months.',
            'time.required' => __('Choose a time.'),
            'time.in' => __('Choose a time from the list.'),
            'district.required_if' => __('Choose the district for the meeting.'),
            'district.exists' => __('Choose a district from the list.'),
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
        if (! str_starts_with($property, 'files')) {
            $this->validateOnly($property);
        }
    }

    /**
     * New files are added to those already chosen. Any that cannot be sent are
     * dropped at once with a message naming them, so the rest can still go.
     */
    public function updatedFiles(): void
    {
        $this->resetErrorBag('files');
        $messages = $this->messages();
        $kept = [];
        foreach ($this->files as $file) {
            $check = Validator::make(['file' => $file], ['file' => $this->rules()['files.*']],
                ['file.mimes' => $messages['files.*.mimes'], 'file.max' => $messages['files.*.max']]);
            if ($check->fails()) {
                $this->addError('files', Str::limit($file->getClientOriginalName(), 40).': '.$check->errors()->first('file'));

                continue;
            }
            $kept[] = $file;
        }
        if (count($kept) > self::MAX_FILES) {
            $kept = array_slice($kept, 0, self::MAX_FILES);
            $this->addError('files', $messages['files.max']);
        }
        $this->files = $kept;
    }

    public function removeFile(int $index): void
    {
        unset($this->files[$index]);
        $this->files = array_values($this->files);
        $this->resetErrorBag('files');
    }

    public function submit(): void
    {
        $key = 'consultation:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('details', __('Too many requests. Please try again in a few minutes.'));

            return;
        }

        $data = $this->validate();
        RateLimiter::hit($key, 600);

        $consultation = Consultation::create([
            'user_id' => auth()->id(),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => ($data['phone'] ?? '') !== '' ? (new PhoneNumber($data['phone'], setting('formats.phone_country', 'UG')))->formatE164() : null,
            'service' => $data['service'],
            'expert' => $data['expert'] ?: null,
            'details' => $data['details'],
            'preferred_at' => Carbon::parse($data['date'].' '.$data['time'], setting('formats.timezone'))->utc(),
            'mode' => $data['mode'],
            'district_id' => $data['mode'] === MeetingMode::InPerson->value ? District::where('slug', $data['district'])->value('id') : null,
            'fee_shown' => setting('general.consultation_fee') ?: null,
            'source' => $this->source,
        ]);
        foreach ($data['files'] ?? [] as $file) {
            $consultation->addMedia($file->getRealPath())
                ->usingFileName(Str::random(40).'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()))
                ->usingName(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 120, ''))
                ->toMediaCollection('files');
        }
        Notification::send(Consultation::team(), new ConsultationReceived($consultation));

        $this->reset('service', 'expert', 'details', 'date', 'time', 'mode', 'district', 'files');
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
