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
            self::Browse => __('Browse all'),
            self::Update => __('Edit'),
            self::ForceDelete => __('Delete forever'),
            default => ucfirst($this->value),
        };
    }

    public function describe(): string
    {
        return match ($this) {
            self::Browse => __('See the list'),
            self::View => __('Open one record'),
            self::Create => __('Add new records'),
            self::Update => __('Change records'),
            self::Delete => __('Move records to the trash'),
            self::Restore => __('Bring records back from the trash'),
            self::ForceDelete => __('Delete from the trash for good'),
            self::Export => __('Download as a spreadsheet'),
        };
    }
}
