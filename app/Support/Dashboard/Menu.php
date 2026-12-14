<?php

namespace App\Support\Dashboard;

use App\Enums\Permission;
use App\Enums\Scope;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * The dashboard menu (D-11). One list for everyone; each item shows only to
 * users whose permissions allow it. Items whose screens are not built yet
 * have no route and show as "Soon", so people can see what is coming.
 */
class Menu
{
    /** @return list<array{group: ?string, items: list<array{key: string, label: string, icon: string, url: ?string, active: bool, count: ?int, hot: bool}>}> */
    public static function for(User $user, array $counts = []): array
    {
        $own = fn (string $key, string $all, string $mine) => $user->grant($key) === Scope::Own ? $mine : $all;

        $groups = [
            [null, [
                ['overview', 'Overview', 'layout-dashboard', 'dashboard', true],
            ]],
            ['Work', [
                ['consultations', $own('consultations.browse', 'Consultations', 'My consultations'), 'message-square', 'dashboard.consultations', $user->grant('consultations.browse') !== null],
                ['role-requests', 'Role requests', 'user-check', 'dashboard.role-requests', $user->can(Permission::RoleRequestsDecide->value)],
                ['moderation', 'Listing moderation', 'shield-check', 'dashboard.moderation', $user->can(Permission::ListingsModerate->value)],
                ['kyc', 'KYC checks', 'id-card', null, $user->can(Permission::KycDecide->value)],
            ]],
            ['Records', [
                ['listings', $own('listings.browse', 'Listings', 'My listings'), 'package', 'dashboard.listings', $user->grant('listings.browse') !== null],
            ]],
            ['People', [
                ['users', 'Users', 'users', 'dashboard.users', $user->can('users.browse')],
                ['invitations', 'Invitations', 'mail', 'dashboard.invitations', $user->can('invitations.browse')],
                ['roles', 'Roles and permissions', 'shield', 'dashboard.roles', $user->can('roles.browse')],
            ]],
            ['Platform', [
                ['prices', 'Prices', 'trending-up', null, $user->can('prices.browse')],
                ['minerals', 'Atlas content', 'gem', null, $user->can('minerals.browse')],
                ['audit', 'Audit log', 'history', 'dashboard.audit', $user->can('audit.browse')],
                ['trash', 'Trash', 'trash-2', 'dashboard.trash', collect(['users', 'consultations', 'listings'])->contains(fn ($r) => $user->grant("{$r}.restore"))],
            ]],
            ['Design', [
                ['components', 'Components', 'component', 'styleguide', $user->isTeamMember()],
            ]],
        ];

        $menu = [];
        foreach ($groups as [$group, $items]) {
            $visible = [];
            foreach ($items as [$key, $label, $icon, $route, $allowed]) {
                if (! $allowed) {
                    continue;
                }
                $visible[] = [
                    'key' => $key,
                    'label' => $label,
                    'icon' => $icon,
                    'url' => $route ? route($route) : null,
                    'active' => $route !== null && ($key === 'overview' ? Route::is($route) : (Route::is($route) || Route::is("{$route}.*"))),
                    'count' => $counts[$key] ?? null,
                    'hot' => in_array($key, ['consultations', 'role-requests', 'moderation', 'kyc'], true),
                ];
            }
            if ($visible) {
                $menu[] = ['group' => $group, 'items' => $visible];
            }
        }

        return $menu;
    }
}
