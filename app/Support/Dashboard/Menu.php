<?php

namespace App\Support\Dashboard;

use App\Enums\Permission;
use App\Enums\Scope;
use App\Livewire\Dashboard\Settings;
use App\Models\Invoice;
use App\Models\SourcingBrief;
use App\Models\User;
use App\Support\Identity\Kyc;
use App\Support\Lists\Lists;
use Illuminate\Support\Facades\Route;

/**
 * The dashboard menu (D-11). One list for everyone; each item shows only to
 * users whose permissions allow it. Screens not built yet sit in "Coming
 * later" with the phase that brings them, so people can see what is coming.
 */
class Menu
{
    /** @return list<array{group: ?string, items: list<array{key: string, label: string, icon: string, url: ?string, phase: ?string, active: bool, count: ?int, hot: bool}>}> */
    public static function for(User $user, array $counts = []): array
    {
        $own = fn (string $key, string $all, string $mine) => $user->grant($key) === Scope::Own ? $mine : $all;

        $groups = [
            [null, [
                ['overview', 'Overview', 'layout-dashboard', 'dashboard', true],
            ]],
            ['Work', [
                ['service-orders', $own('service-orders.browse', 'Service orders', 'My service orders'), 'briefcase-business', 'dashboard.service-orders', $user->grant('service-orders.browse') !== null],
                ['reconciliation', 'Reconciliation', 'scale', 'dashboard.reconciliation', $user->can(Permission::FinanceView->value)],
                ['money', 'My money', 'wallet', 'dashboard.money', ! $user->isTeamMember()],
                ['saved', 'Saved', 'bookmark', 'dashboard.saved', ! $user->isTeamMember()],
                ['invoices', $user->can(Permission::FinanceView->value) || $user->can(Permission::InvoicesIssue->value) ? 'Invoices' : 'My invoices', 'receipt', 'dashboard.invoices', $user->can(Permission::FinanceView->value) || $user->can(Permission::InvoicesIssue->value) || Invoice::where('client_id', $user->id)->exists()],
                ['sourcing', 'Sourcing briefs', 'list-checks', 'dashboard.sourcing', $user->grant('service-orders.update') === Scope::All || SourcingBrief::where('client_id', $user->id)->whereNotNull('shared_at')->exists()],
                ['orders', $own('orders.browse', 'Exchange orders', 'My trades'), 'clipboard-list', 'dashboard.orders', $user->grant('orders.browse') !== null],
                ['consultations', $own('consultations.browse', 'Consultations', 'My consultations'), 'message-square', 'dashboard.consultations', $user->grant('consultations.browse') !== null],
                ['role-requests', 'Role requests', 'user-check', 'dashboard.role-requests', $user->can(Permission::RoleRequestsDecide->value)],
                ['moderation', 'Listing moderation', 'shield-check', 'dashboard.moderation', $user->can(Permission::ListingsModerate->value)],
                ['kyc', 'KYC checks', 'id-card', 'dashboard.kyc', $user->can('kyc.browse')],
                ['profile-review', 'Profile review', 'badge-check', 'dashboard.profile-review', $user->can(Permission::ProfilesModerate->value)],
            ]],
            ['Records', [
                ['listings', $own('listings.browse', 'Listings', 'My listings'), 'package', 'dashboard.listings', $user->grant('listings.browse') !== null],
                ['identity', $user->identity_verified_at ? 'Identity: verified' : 'Verify your identity', 'badge-check', 'dashboard.identity', Kyc::open() && ! $user->isTeamMember()],
                ['profile', 'My profile', 'user-round-pen', 'dashboard.profile', $user->can('profiles.create') || $user->profiles()->exists()],
                ['minerals', 'Atlas content', 'gem', 'dashboard.atlas', $user->can('minerals.browse')],
                ['prices', 'Prices', 'trending-up', 'dashboard.prices', $user->can('prices.browse')],
                ['services', 'Services', 'briefcase', 'dashboard.services', $user->can('services.browse')],
                ['pages', 'Pages and Help', 'file-text', 'dashboard.pages', $user->can('pages.browse')],
                ['news', 'Mineral news', 'newspaper', 'dashboard.news', $user->can('news.browse')],
                ['mines', 'Mines register', 'pickaxe', 'dashboard.mines', $user->can('mines.browse')],
            ]],
            ['People', [
                ['users', 'Users', 'users', 'dashboard.users', $user->can('users.browse')],
                ['invitations', 'Invitations', 'mail', 'dashboard.invitations', $user->can('invitations.browse')],
                ['roles', 'Roles and permissions', 'shield', 'dashboard.roles', $user->can('roles.browse')],
            ]],
            ['Platform', [
                ['reports', 'Reports', 'chart-column', 'dashboard.reports', $user->can(Permission::ReportsView->value)],
                ['audit', 'Audit log', 'history', 'dashboard.audit', $user->can('audit.browse')],
                ['settings', 'Settings', 'settings', Settings::visibleGroups($user) === [] ? 'dashboard.settings.lists' : 'dashboard.settings', Settings::visibleGroups($user) !== [] || Lists::visibleTo($user)],
                ['trash', 'Trash', 'trash-2', 'dashboard.trash', collect(['users', 'consultations', 'listings', 'pages'])->contains(fn ($r) => $user->grant("{$r}.restore"))],
            ]],
            ['Design', [
                ['components', 'Components', 'component', 'styleguide', $user->isTeamMember()],
            ]],
            // Screens not built yet, with the phase that brings them (docs/IMPLEMENTATION.md).
            ['Coming later', [
                ['payments', 'Payments', 'wallet', 'P5', $user->isTeamMember()],
            ]],
        ];

        $menu = [];
        foreach ($groups as [$group, $items]) {
            $visible = [];
            foreach ($items as [$key, $label, $icon, $route, $allowed]) {
                if (! $allowed) {
                    continue;
                }
                $later = $group === 'Coming later';
                $visible[] = [
                    'key' => $key,
                    'label' => $label,
                    'icon' => $icon,
                    'url' => $route && ! $later ? route($route) : null,
                    'phase' => $later ? $route : null,
                    'active' => $route !== null && ! $later && ($key === 'overview' ? Route::is($route) : (Route::is($route) || Route::is("{$route}.*"))),
                    'count' => $counts[$key] ?? null,
                    'hot' => in_array($key, ['service-orders', 'orders', 'profile-review', 'consultations', 'role-requests', 'moderation', 'kyc'], true),
                ];
            }
            if ($visible) {
                $menu[] = ['group' => $group, 'items' => $visible];
            }
        }

        return $menu;
    }
}
