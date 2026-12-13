<?php

namespace App\Livewire\Styleguide;

use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Styleguide demo: shows APX UI form components bound to Livewire with
 * live validation. It stores nothing.
 */
class FormDemo extends Component
{
    #[Validate('required|email|max:255')]
    public string $email = '';

    #[Validate('required|in:copper,gold,tin,lithium')]
    public string $mineral = '';

    #[Validate('required|string|min:20|max:500')]
    public string $message = '';

    public bool $sent = false;

    public function submit(): void
    {
        $this->validate();
        $this->sent = true;
        $this->reset('email', 'mineral', 'message');
    }

    public function render()
    {
        return view('livewire.styleguide.form-demo');
    }
}
