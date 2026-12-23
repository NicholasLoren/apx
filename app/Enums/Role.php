<?php

namespace App\Enums;

/**
 * Built-in roles (FRD §2, D-07). A user may hold several roles and gets the
 * widest grant of each. Code checks permissions, never role names; the one
 * exception is Super admin, which passes every check (Gate::before, D-07).
 */
enum Role: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case Staff = 'staff';
    case Analyst = 'analyst';
    case KycOfficer = 'kyc-officer';
    case FinanceOfficer = 'finance-officer';
    case Professional = 'professional';
    case Company = 'company';
    case Lister = 'lister';
    case EquipmentSupplier = 'equipment-supplier';
    case Client = 'client';

    /** Roles a signed-in user may request (FR-111). Staff approve. */
    public static function requestable(): array
    {
        return [self::Professional, self::Company, self::Lister, self::EquipmentSupplier];
    }

    /** Roles only someone with `users.inviteAdmin` may hand out (D-08). */
    public function isAdminLevel(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => __('Super admin'),
            self::Staff => __('Staff moderator'),
            self::Analyst => __('Market analyst'),
            self::KycOfficer => __('KYC officer'),
            self::FinanceOfficer => __('Finance officer'),
            self::EquipmentSupplier => __('Equipment supplier'),
            default => ucfirst($this->value),
        };
    }

    public function describe(): string
    {
        return match ($this) {
            self::SuperAdmin => __('Owns the platform. Passes every check and is the only role that manages admins and roles.'),
            self::Admin => __('Runs the platform day to day. Cannot change roles, invite admins or change how long data is kept.'),
            self::Staff => __('Works the queues: consultations, service orders, listing and profile moderation.'),
            self::KycOfficer => __('Checks identities: opens KYC documents and decides each check (D-24).'),
            self::FinanceOfficer => __('Follows the money: payments on orders, disputes and their settlement (D-24).'),
            self::EquipmentSupplier => __('Sells or hires out mining equipment on the marketplace. Needs KYC.'),
            self::Analyst => __('Keeps prices, atlas content and mineral news up to date.'),
            self::Professional => __('Geologist, lawyer or specialist with a public expert profile. Needs KYC.'),
            self::Company => __('Company profile and team. Needs KYC.'),
            self::Lister => __('Posts marketplace listings. Needs KYC.'),
            self::Client => __('Every account that signs up. Books and enquires.'),
        };
    }

    /**
     * Default grants, applied when the role is first created (and by
     * `apx:roles:reset`). After that the roles screen is the source of truth.
     *
     * @return array<string, Scope> permission key => scope
     */
    public function defaults(): array
    {
        $grant = fn (Resource $r, array $abilities, Scope $scope = Scope::All) => collect($abilities)
            ->mapWithKeys(fn (Ability $a) => [$r->key($a, Scope::All) => $scope])->all();
        $every = fn (Resource $r) => $grant($r, $r->abilities());
        $special = fn (Permission ...$p) => collect($p)->mapWithKeys(fn (Permission $x) => [$x->value => Scope::All])->all();
        [$B, $V, $C, $U, $D, $R, $E] = [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Delete, Ability::Restore, Ability::Export];
        $self = $grant(Resource::Users, [$V, $U], Scope::Own);
        $enquire = $grant(Resource::Consultations, [$B, $V], Scope::Own) + $grant(Resource::Consultations, [$C]);
        // FR-73: everyone who signs up can buy and sell on the exchange, in their own orders.
        $trade = $grant(Resource::Orders, [$B, $V, $U], Scope::Own) + $grant(Resource::Orders, [$C]);
        // FR-50, FR-51: professionals and companies keep their own profile.
        // FR-70: clients order work; professionals deliver work assigned to them. Both see only their own.
        $work = $grant(Resource::ServiceOrders, [$B, $V, $U], Scope::Own) + $grant(Resource::ServiceOrders, [$C]);
        $profile = $grant(Resource::Profiles, [$B, $V, $U, $D], Scope::Own) + $grant(Resource::Profiles, [$C]);

        return match ($this) {
            self::SuperAdmin => [],
            self::Admin => $grant(Resource::Users, [$B, $V, $U, $D, $R, $E]) + $every(Resource::Invitations)
                + $grant(Resource::Roles, [$B, $V]) + $every(Resource::Consultations) + $every(Resource::Listings) + $grant(Resource::Orders, [$B, $V, $E]) + $every(Resource::ServiceOrders) + $grant(Resource::Profiles, [$B, $V, $U, $D, $E])
                + $every(Resource::Kyc) + $every(Resource::Prices) + $every(Resource::Minerals) + $every(Resource::Services) + $every(Resource::Pages) + $every(Resource::News) + $every(Resource::Mines) + $every(Resource::Audit)
                + $special(Permission::TeamMember, Permission::ListingsModerate, Permission::ProfilesModerate, Permission::OrdersResolve, Permission::KycDecide, Permission::PricesOverride, Permission::PagesPublish, Permission::NewsPublish,
                    Permission::UsersInvite, Permission::UsersSuspend, Permission::SystemQueues, Permission::SystemBackups, Permission::RoleRequestsDecide,
                    Permission::SettingsView, Permission::SettingsGeneral, Permission::SettingsBranding, Permission::SettingsFormats,
                    Permission::SettingsNotifications, Permission::SettingsUploads, Permission::SettingsExports, Permission::SettingsLists,
                    Permission::SettingsPrices, Permission::SettingsExchange, Permission::SettingsKyc, Permission::SettingsInvoices, Permission::SettingsCommunications, Permission::SettingsPayments, Permission::SettingsCommission, Permission::PayoutsSend, Permission::InvoicesIssue, Permission::FinanceView, Permission::ReportsView),
            self::Staff => $grant(Resource::Consultations, [$B, $V, $U, $E]) + $grant(Resource::Listings, [$B, $V, $U]) + $grant(Resource::Orders, [$B, $V]) + $grant(Resource::ServiceOrders, [$B, $V, $C, $U]) + $grant(Resource::Profiles, [$B, $V])
                + $grant(Resource::Users, [$B, $V]) + $grant(Resource::Services, [$B, $V, $U]) + $grant(Resource::Pages, [$B, $V, $C, $U]) + $grant(Resource::Mines, [$B, $V, $C, $U])
                + $special(Permission::TeamMember, Permission::ListingsModerate, Permission::ProfilesModerate, Permission::OrdersResolve, Permission::RoleRequestsDecide),
            self::KycOfficer => $every(Resource::Kyc) + $grant(Resource::Users, [$B, $V]) + $self + $special(Permission::TeamMember, Permission::KycDecide),
            self::FinanceOfficer => $grant(Resource::Orders, [$B, $V, $E]) + $grant(Resource::ServiceOrders, [$B, $V, $E]) + $grant(Resource::Users, [$B, $V]) + $grant(Resource::Audit, [$B, $V]) + $self
                + $special(Permission::TeamMember, Permission::OrdersResolve, Permission::InvoicesIssue, Permission::FinanceView, Permission::PayoutsSend, Permission::ReportsView),
            self::Analyst => $every(Resource::Prices) + $grant(Resource::Minerals, [$B, $V, $C, $U, $E]) + $every(Resource::News)
                + $grant(Resource::Listings, [$B, $V]) + $self
                + $special(Permission::TeamMember, Permission::PricesOverride, Permission::NewsPublish),
            self::Lister => $grant(Resource::Listings, [$B, $V, $U, $D, $R], Scope::Own) + $grant(Resource::Listings, [$C]) + $trade + $work + $self,
            // FR-55: a supplier lists equipment and keeps a supplier profile.
            self::EquipmentSupplier => $grant(Resource::Listings, [$B, $V, $U, $D, $R], Scope::Own) + $grant(Resource::Listings, [$C]) + $trade + $work + $profile + $self,
            self::Professional, self::Company => $enquire + $trade + $work + $profile + $self,
            self::Client => $enquire + $trade + $work + $self,
        };
    }
}
