<?php

namespace App\Enums;

/** What a permission lets you do to a resource (D-09). */
enum Ability: string
{
    case Browse = 'browse';
    case View = 'view';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Restore = 'restore';
    case ForceDelete = 'forceDelete';
    case Export = 'export';

    public function label(): string
    {
        return match ($this) {
            self::Browse => 'Browse all',
            self::Update => 'Edit',
            self::ForceDelete => 'Delete forever',
            default => ucfirst($this->value),
        };
    }

    public function describe(): string
    {
        return match ($this) {
            self::Browse => 'See the list',
            self::View => 'Open one record',
            self::Create => 'Add new records',
            self::Update => 'Change records',
            self::Delete => 'Move records to the trash',
            self::Restore => 'Bring records back from the trash',
            self::ForceDelete => 'Delete from the trash for good',
            self::Export => 'Download as a spreadsheet',
        };
    }
}
