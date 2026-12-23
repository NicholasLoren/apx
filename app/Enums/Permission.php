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
    case SystemBackups = 'system.backups';
    case SystemBackupsDownload = 'system.backupsDownload';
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
    case SettingsCommunications = 'settings.communications';
    case SettingsPayments = 'settings.payments';
    case SettingsCommission = 'settings.commission';
    case PayoutsSend = 'payouts.send';
    case InvoicesIssue = 'invoices.issue';
    case FinanceView = 'finance.view';
    case ReportsView = 'reports.view';

    public function label(): string
    {
        return match ($this) {
            self::TeamMember => __('Team member: sees the team\'s work, signs in with a password only'),
            self::ListingsModerate => __('Approve or reject listings'),
            self::ProfilesModerate => __('Approve, send back or take down expert and company profiles'),
            self::OrdersResolve => __('Settle disputed exchange and service orders, and see reported messages'),
            self::KycDecide => __('Approve or reject KYC checks'),
            self::PagesPublish => __('Publish pages and Help articles, or take Help articles off the site'),
            self::NewsPublish => __('Publish news items, or take them off the site'),
            self::PricesOverride => __('Set manual price quotes that replace the shown price until they expire'),
            self::UsersInvite => __('Invite people'),
            self::UsersInviteAdmin => __('Invite admins and super admins'),
            self::UsersImpersonate => __('Sign in as another user'),
            self::UsersSuspend => __('Suspend and reactivate accounts'),
            self::RoleRequestsDecide => __('Approve or reject role requests'),
            self::SystemQueues => __('Open the queue monitor (Horizon)'),
            self::SystemBackups => __('See backups and start one'),
            self::SystemBackupsDownload => __('Download backup files (they hold all the platform\'s data, encrypted)'),
            self::SettingsView => __('See the platform settings'),
            self::SettingsGeneral => __('Change general settings: name, contact details, sign-up, site notice'),
            self::SettingsBranding => __('Change branding: logo, site icon, colours, typefaces'),
            self::SettingsFormats => __('Change number, money, date and phone formats'),
            self::SettingsNotifications => __('Change which emails are sent and who they come from'),
            self::SettingsUploads => __('Change upload limits and photo optimisation'),
            self::SettingsExports => __('Change export limits and spreadsheet headings'),
            self::SettingsRetention => __('Change how long the trash and personal data are kept'),
            self::SettingsPrices => __('Change price settings and automatic price feeds: sources, keys, when prices count as out of date, how long manual quotes last'),
            self::SettingsExchange => __('Change exchange settings: how long buyers have to pay'),
            self::SettingsKyc => __('Change identity check settings: whether checks are offered and required'),
            self::SettingsInvoices => __('Change invoice settings: seller details, tax, numbering, payment terms'),
            self::SettingsPayments => __('Change online payments: the Pesapal account and whether people can pay online'),
            self::SettingsCommission => __('Change commission: rates by kind of trade, overrides, who pays it and when'),
            self::PayoutsSend => __('Record payouts to sellers and providers as sent, or hold and cancel them'),
            self::SettingsCommunications => __('Change email and text message delivery: servers, keys and which messages go by text'),
            self::InvoicesIssue => __('Issue invoices, record their payment and void them'),
            self::ReportsView => __('See reports: sign-ups, listings, experts, bookings and completed work by period'),
            self::FinanceView => __('See payments, reconciliation and money figures in reports'),
            self::SettingsLists => __('Change dropdown lists: mineral groups, listing types, price units, services, service and expert categories, reasons'),
        };
    }
}
