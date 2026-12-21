<?php

namespace App\Enums;

/**
 * Things a permission can be about (D-09). Each resource lists the abilities
 * that make sense for it, and whether a grant can be limited to the user's
 * own records. Permission names are `resource.ability`, plus `.own` for the
 * own-records grant: `listings.update` reaches every listing,
 * `listings.update.own` only the user's own.
 */
enum Resource: string
{
    case Users = 'users';
    case Invitations = 'invitations';
    case Roles = 'roles';
    case Consultations = 'consultations';
    case Listings = 'listings';
    case Orders = 'orders';
    case ServiceOrders = 'service-orders';
    case Profiles = 'profiles';
    case Kyc = 'kyc';
    case Prices = 'prices';
    case Minerals = 'minerals';
    case Services = 'services';
    case Pages = 'pages';
    case News = 'news';
    case Mines = 'mines';
    case Audit = 'audit';

    public function label(): string
    {
        return match ($this) {
            self::Kyc => __('KYC checks'),
            self::Minerals => __('Atlas content'),
            self::Services => __('Services catalogue'),
            self::Pages => __('Pages and Help'),
            self::News => __('Mineral news'),
            self::Mines => __('Mines register'),
            self::Audit => __('Audit log'),
            self::Orders => __('Exchange orders'),
            self::ServiceOrders => __('Service orders'),
            self::Profiles => __('Expert and company profiles'),
            default => ucfirst($this->value),
        };
    }

    /** @return list<Ability> */
    public function abilities(): array
    {
        $all = Ability::cases();

        return match ($this) {
            self::Users => array_values(array_filter($all, fn (Ability $a) => $a !== Ability::Create)), // people join or are invited
            self::Invitations => [Ability::Browse, Ability::View, Ability::Delete, Ability::Export], // sending one needs users.invite
            self::Roles => [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Delete],
            self::Kyc => [Ability::Browse, Ability::View, Ability::Export],
            self::Prices => [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Export],
            self::Services => [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Delete],
            self::Pages => [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Delete, Ability::Restore, Ability::ForceDelete],
            self::Audit => [Ability::Browse, Ability::View, Ability::Export],
            // Own: orders the user buys or sells in. Updating means taking part (proposing, accepting, messaging).
            self::Orders => [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Export],
            // Own: orders the user asked for or is assigned to deliver. Updating means taking part.
            self::ServiceOrders => [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Delete, Ability::Restore, Ability::Export],
            self::News => [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Delete], // publishing needs news.publish
            self::Mines => [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Delete], // FR-47: publishing needs recorded consent
            self::Profiles => [Ability::Browse, Ability::View, Ability::Create, Ability::Update, Ability::Delete, Ability::Export], // publishing needs profiles.moderate
            default => $all,
        };
    }

    /** Whether a grant can be limited to the user's own records. */
    public function ownable(): bool
    {
        return in_array($this, [self::Users, self::Consultations, self::Listings, self::Orders, self::ServiceOrders, self::Profiles], true);
    }

    public function supports(Ability $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }

    public function key(Ability $ability, ?Scope $scope = Scope::All): string
    {
        return $this->value.'.'.$ability->value.($scope === Scope::Own ? '.own' : '');
    }
}
