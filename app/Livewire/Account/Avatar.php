<?php

namespace App\Livewire\Account;

use App\Support\Auditor;
use App\Support\WebpImage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * The signed-in person's profile photo (Your account). Cropped square in the
 * browser, then stored as WebP without metadata. Only the person can change
 * their own photo here.
 */
class Avatar extends Component
{
    use WithFileUploads;

    public $photo = null;

    public function updatedPhoto(Auditor $auditor): void
    {
        $max = (int) setting('uploads.avatar_mb', 5);
        $this->validate(
            ['photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:'.$max * 1024, 'dimensions:min_width=96,min_height=96,max_width=10000,max_height=10000']],
            ['photo.max' => __('The photo can be up to :max MB.', ['max' => $max]), 'photo.dimensions' => __('The photo needs to be between 96 × 96 and 10,000 × 10,000 pixels.')],
        );

        $user = auth()->user();
        $user->addMedia(WebpImage::make($this->photo->getRealPath(), 512))
            ->usingFileName(Str::random(40).'.webp')->toMediaCollection('avatar');
        $auditor->record('user.avatar_changed', $user);
        $this->reset('photo');
        $this->dispatch('toast', message: __('Profile photo saved.'));
    }

    public function remove(Auditor $auditor): void
    {
        $user = auth()->user();
        $user->clearMediaCollection('avatar');
        $auditor->record('user.avatar_removed', $user);
        $this->dispatch('toast', message: __('Profile photo removed.'));
    }

    public function render()
    {
        return view('livewire.account.avatar', ['user' => auth()->user()->load('media')]);
    }
}
