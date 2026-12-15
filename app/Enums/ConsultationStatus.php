<?php

namespace App\Enums;

/** FR-61: New → Qualified → Booked → Completed or Lost. */
enum ConsultationStatus: string
{
    case New = 'new';
    case Qualified = 'qualified';
    case Booked = 'booked';
    case Completed = 'completed';
    case Lost = 'lost';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::New => 'primary',
            self::Qualified => 'ind',
            self::Booked => 'claim',
            self::Completed => 'success',
            self::Lost => 'outline',
        };
    }

    /** The one-step move offered in menus; booking needs a time, so it goes through the form. */
    public function next(): ?self
    {
        return match ($this) {
            self::New => self::Qualified,
            self::Booked => self::Completed,
            default => null,
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::Qualified, self::Booked], true);
    }
}
