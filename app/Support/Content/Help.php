<?php

namespace App\Support\Content;

use App\Models\Page;
use Illuminate\Support\Facades\Route;

/**
 * The Help Center article for each screen (FR-03). The help icon in the
 * dashboard bar and `x-ui.help-link` use it, so every screen can say how it
 * works. Falls back to the Help Center when an article is missing,
 * unpublished or for the team only and the reader is not on the team.
 */
class Help
{
    /** Route name (or prefix ending in .*) => article slug. First match wins. */
    public const ROUTES = [
        'dashboard' => 'your-dashboard',
        'dashboard.notifications*' => 'your-dashboard',
        'dashboard.exports*' => 'your-data',
        'dashboard.money' => 'my-money',
        'dashboard.saved' => 'save-offers-and-follow-sellers',
        'dashboard.orders*' => 'exchange-orders',
        'dashboard.service-orders*' => 'service-orders',
        'dashboard.consultations*' => 'after-you-book',
        'dashboard.listings*' => 'list-for-sale',
        'dashboard.identity' => 'identity-checks',
        'dashboard.profile' => 'publish-your-profile',
        'dashboard.invoices*' => 'paying-for-services',
        'dashboard.sourcing*' => 'team-sourcing-briefs',
        'dashboard.moderation' => 'team-moderation',
        'dashboard.profile-review' => 'team-moderation',
        'dashboard.kyc*' => 'team-identity-checks',
        'dashboard.role-requests' => 'team-people-and-roles',
        'dashboard.users*' => 'team-people-and-roles',
        'dashboard.invitations' => 'team-people-and-roles',
        'dashboard.roles' => 'team-people-and-roles',
        'dashboard.reconciliation' => 'team-money',
        'dashboard.payments' => 'team-payments',
        'dashboard.payouts' => 'team-commission-payouts',
        'dashboard.reports*' => 'team-money',
        'dashboard.atlas' => 'team-content',
        'dashboard.geology' => 'team-geology-map',
        'dashboard.prices' => 'team-content',
        'dashboard.services' => 'team-content',
        'dashboard.pages' => 'team-content',
        'dashboard.news' => 'team-news-sources',
        'dashboard.mines' => 'team-mines-register',
        'dashboard.settings*' => 'team-settings',
        'dashboard.audit' => 'team-settings',
        'dashboard.trash' => 'team-settings',
        'dashboard.backups' => 'team-settings',
        'marketplace.*' => 'how-apxtract-works',
        'experts.*' => 'find-an-expert',
        'suppliers' => 'find-an-expert',
        'mines.*' => 'mines-register',
    ];

    /** The article slug for a route name, or null. */
    public static function slugFor(?string $route): ?string
    {
        if ($route === null) {
            return null;
        }
        foreach (self::ROUTES as $pattern => $slug) {
            if ($pattern === $route || (str_ends_with($pattern, '*') && str_starts_with($route, rtrim($pattern, '*')))) {
                return $slug;
            }
        }

        return null;
    }

    /** Where help for this screen lives: its article if the reader can open it, otherwise the Help Center. */
    public static function url(?string $slug = null): string
    {
        $slug ??= self::slugFor(Route::currentRouteName());
        if ($slug && Page::published()->visibleTo(auth()->user())->where('kind', 'help')->where('slug', $slug)->exists()) {
            return route('help.show', $slug);
        }

        return route('help.index');
    }
}
