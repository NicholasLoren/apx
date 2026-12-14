<?php

namespace App\Support\Access;

use App\Enums\Permission;
use App\Enums\Resource;
use App\Enums\Scope;

/** Every permission name the app knows (D-09). */
class Catalogue
{
    /** @return list<string> */
    public static function names(): array
    {
        $names = [];

        foreach (Resource::cases() as $resource) {
            foreach ($resource->abilities() as $ability) {
                $names[] = $resource->key($ability);
                if ($resource->ownable()) {
                    $names[] = $resource->key($ability, Scope::Own);
                }
            }
        }

        return [...$names, ...array_map(fn (Permission $p) => $p->value, Permission::cases())];
    }
}
