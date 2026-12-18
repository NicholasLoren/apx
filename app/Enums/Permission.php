<?php

namespace App\Enums;

/**
 * Special permissions (D-09): actions that are not plain resource abilities.
 * Resource abilities (`listings.update`, `users.browse.own` …) come from
 * Resource and Ability; `App\Support\Access\Catalogue` lists every name.
 */
enum Permission: string
{
    case TeamMember = 'team.member';
    case ListingsModerate = 'listings.moderate';
    case ProfilesModerate = 'profiles.moderate';
    case OrdersResolve = 'orders.resolve';
    case KycDecide = 'kyc.decide';
    case PricesOverride = 'prices.override';
    case PagesPublish = 'pages.publish';
    case NewsPublish = 'news.publish';
    case UsersInvite = 'users.invite';
    case UsersInviteAdmin = 'users.inviteAdmin';
    case UsersImpersonate = 'users.impersonate';
    case UsersSuspend = 'users.suspend';
    case RoleRequestsDecide = 'roleRequests.decide';
    case SystemQueues = 'system.queues';
    case SettingsView = 'settings.view';
    case SettingsGeneral = 'settings.general';
    case SettingsBranding = 'settings.branding';
    case SettingsFormats = 'settings.formats';
    case SettingsNotifications = 'settings.notifications';
    case SettingsUploads = 'settings.uploads';
    case SettingsExports = 'settings.exports';
    case SettingsRetention = 'settings.retention';
    case SettingsPrices = 'settings.prices';
    case SettingsExchange = 'settings.exchange';
    case SettingsKyc = 'settings.kyc';
    case SettingsLists = 'settings.lists';
    case SettingsInvoices = 'settings.invoices';
    case InvoicesIssue = 'invoices.issue';
    case FinanceView = 'finance.view';
    case ReportsView = 'reports.view';

    public function label(): string
    {
        return match ($this) {
            self::TeamMember => 'Team member: sees the team\'s work, signs in with a password only',
            self::ListingsModerate => 'Approve or reject listings',
            self::ProfilesModerate => 'Approve, send back or take down expert and company profiles',
            self::OrdersResolve => 'Settle disputed exchange and service orders, and see reported messages',
            self::KycDecide => 'Approve or reject KYC checks',
            self::PagesPublish => 'Publish pages and Help articles, or take Help articles off the site',
            self::NewsPublish => 'Publish news items, or take them off the site',
            self::PricesOverride => 'Set manual price quotes that replace the shown price until they expire',
            self::UsersInvite => 'Invite people',
            self::UsersInviteAdmin => 'Invite admins and super admins',
            self::UsersImpersonate => 'Sign in as another user',
            self::UsersSuspend => 'Suspend and reactivate accounts',
            self::RoleRequestsDecide => 'Approve or reject role requests',
            self::SystemQueues => 'Open the queue monitor (Horizon)',
            self::SettingsView => 'See the platform settings',
            self::SettingsGeneral => 'Change general settings: name, contact details, sign-up, site notice',
            self::SettingsBranding => 'Change branding: logo, site icon, colours, typefaces',
            self::SettingsFormats => 'Change number, money, date and phone formats',
            self::SettingsNotifications => 'Change which emails are sent and who they come from',
            self::SettingsUploads => 'Change upload limits and photo optimisation',
            self::SettingsExports => 'Change export limits and spreadsheet headings',
            self::SettingsRetention => 'Change how long the trash and personal data are kept',
            self::SettingsPrices => 'Change price settings: when prices count as out of date, how long manual quotes last',
            self::SettingsExchange => 'Change exchange settings: how long buyers have to pay',
            self::SettingsKyc => 'Change identity check settings: whether checks are offered and required',
            self::SettingsInvoices => 'Change invoice settings: seller details, tax, numbering, payment terms',
            self::InvoicesIssue => 'Issue invoices, record their payment and void them',
            self::ReportsView => 'See reports: sign-ups, listings, experts, bookings and completed work by period',
            self::FinanceView => 'See payments, reconciliation and money figures in reports',
            self::SettingsLists => 'Change dropdown lists: mineral groups, listing types, price units, services, service and expert categories, reasons',
        };
    }
}
