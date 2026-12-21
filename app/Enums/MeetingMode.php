<?php

namespace App\Enums;

/** How a client would like to hold a consultation (FR-63). */
enum MeetingMode: string
{
    case Online = 'virtual';
    case InPerson = 'physical';

    public function label(): string
    {
        return match ($this) {
            self::Online => __('Online'),
            self::InPerson => __('In person'),
        };
    }
}
