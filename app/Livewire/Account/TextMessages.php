<?php

namespace App\Livewire\Account;

use App\Support\Auditor;
use App\Support\Settings\Catalogue;
use Livewire\Component;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Your account → Text messages (FR-130): the person's mobile number and whether they agree
 * to get updates by text. Shown while Settings → Text messages is on. Agreeing and
 * withdrawing are recorded in the audit log, as evidence of consent.
 */
class TextMessages extends Component
{
    public string $phone = '';

    public bool $agree = false;

    public function mount(): void
    {
        $user = auth()->user();
        $this->phone = (string) $user->phone;
        $this->agree = $user->sms_consented_at !== null;
    }

    public function save(Auditor $auditor): void
    {
        $country = setting('formats.phone_country', 'UG');
        $data = $this->validate([
            'phone' => [$this->agree ? 'required' : 'nullable', 'string', 'max:30', 'phone:INTERNATIONAL,'.$country],
            'agree' => ['boolean'],
        ], ['phone.required' => __('Add your mobile number to get texts.')], ['phone' => __('mobile number')]);

        $user = auth()->user();
        $phone = $data['phone'] ? (new PhoneNumber($data['phone'], $country))->formatE164() : null;
        $agreed = $data['agree'] && $phone !== null;
        $was = $user->sms_consented_at !== null;
        $user->forceFill([
            'phone' => $phone,
            // A new number needs a new agreement: the date shows when they agreed for this number.
            'sms_consented_at' => $agreed ? ($was && $user->phone === $phone ? $user->sms_consented_at : now()) : null,
        ])->save();

        if ($agreed !== $was || ($agreed && $user->wasChanged('phone'))) {
            $auditor->record($agreed ? 'user.sms_agreed' : 'user.sms_withdrawn', $user);
        }
        $this->phone = (string) $phone;
        $this->agree = $agreed;
        $this->dispatch('toast', message: $agreed ? __('Saved. Updates will come by text as well.') : __('Saved. You will not get texts.'));
    }

    public function render()
    {
        $options = Catalogue::field('sms.messages')->options;

        return view('livewire.account.text-messages', [
            'updates' => array_values(array_intersect_key($options, array_flip((array) setting('sms.messages', [])))),
        ]);
    }
}
