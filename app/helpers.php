<?php

use App\Support\Settings\Settings;

if (! function_exists('setting')) {
    /** A platform setting by its key ("general.site_name"), as saved in Settings or its default. */
    function setting(string $key, mixed $fallback = null): mixed
    {
        return app(Settings::class)->get($key, $fallback);
    }
}

if (! function_exists('sign_up_url')) {
    /** Where "Create an account" or "List for free" leads: sign-up, or log-in while sign-up is closed (Settings → General). */
    function sign_up_url(): string
    {
        return setting('general.registration_open') ? route('register') : route('login');
    }
}
