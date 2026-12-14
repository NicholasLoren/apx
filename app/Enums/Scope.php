<?php

namespace App\Enums;

/** How far a permission reaches (D-09): only the user's own records, or every record. */
enum Scope: string
{
    case Own = 'own';
    case All = 'all';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
