<?php

namespace App\Enums;

/** Sign-in providers (D-18). Each needs a client id and secret in .env to appear. */
enum SocialProvider: string
{
    case Google = 'google';
    case X = 'x';

    public function label(): string
    {
        return match ($this) {
            self::Google => __('Google'),
            self::X => 'X',
        };
    }

    public function configured(): bool
    {
        return filled(config("services.{$this->value}.client_id")) && filled(config("services.{$this->value}.client_secret"));
    }

    /**
     * Providers to show on the sign-in screens: configured ones, and in local
     * development every one, so the screens can be designed and tested.
     *
     * @return list<self>
     */
    public static function offered(): array
    {
        return array_values(array_filter(self::cases(), fn (self $p) => $p->configured() || app()->isLocal()));
    }
}
