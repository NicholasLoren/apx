<?php

namespace App\Enums;

/** Uganda's four statistical regions, used to group districts (FR-22). */
enum Region: string
{
    case Central = 'central';
    case Eastern = 'eastern';
    case Northern = 'northern';
    case Western = 'western';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
