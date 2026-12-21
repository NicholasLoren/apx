<?php

namespace App\Livewire\Account;

use App\Support\Auditor;
use App\Support\PersonalData;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Right of access and portability: a JSON copy of the signed-in user's data
 * (docs/06-privacy.md). Always works on auth()->user(), never on an id from state.
 */
class DownloadData extends Component
{
    public const MAX_PER_HOUR = 3;

    public function download(PersonalData $data, Auditor $auditor): ?StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $key = 'data-export:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            $this->addError('download', __('You have downloaded your data a few times already. Try again in :minutes minutes.', ['minutes' => $minutes]));

            return null;
        }
        RateLimiter::hit($key, 3600);

        $payload = json_encode($data->export($user), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $auditor->record('user.data_exported', $user);

        return response()->streamDownload(
            fn () => print ($payload),
            'apxtract-data-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    public function render()
    {
        return view('livewire.account.download-data');
    }
}
