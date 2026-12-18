<?php

namespace App\Support\Lists;

use App\Enums\Permission;
use App\Models\Consultation;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\ListOption;
use App\Models\Mineral;
use App\Models\MineralGroup;
use App\Models\Price;
use App\Models\Profile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * The dropdown lists people can edit in Settings → Dropdown lists. Mineral
 * groups and listing types have their own tables; the rest live in
 * `list_options`. Every row has a slug (what records store), a name (what
 * people see), a sort order and a hidden flag. Read through here: it is cached.
 */
final class Lists
{
    /** key => [title, what it is for, model with its own table (null = list_options)]. */
    public const LISTS = [
        'mineral-groups' => ['Mineral groups', 'The tabs on the public atlas and the groups to pick from in Atlas content.', MineralGroup::class],
        'listing-types' => ['Listing types', 'What sellers can list. A type you add has the common fields only; the extra detail fields belong to the built-in types.', ListingType::class],
        'units' => ['Price units', 'Units for listing prices and mineral prices. The short form follows the price, as in $9,813 /t; the label is what the dropdown shows.', null],
        'payment-methods' => ['Payment methods', 'How buyers can pay sellers on the exchange. Sellers tick the ones they accept on each offer.', null],
        'equipment-categories' => ['Equipment categories', 'The kinds of equipment sellers choose from on an equipment listing.', null],
        'services' => ['Consultation services', 'What visitors can ask for on the consultation form, and the filter on the consultations list.', null],
        'service-categories' => ['Service categories', 'The sections of the services catalogue. A category with no published service is not shown.', null],
        'experts' => ['Expert categories', 'The kinds of professional visitors can ask for on the consultation form, and the disciplines on expert profiles (FR-54).', null],
        'document-kinds' => ['Document kinds', 'What a listing document is: sellers pick one for each PDF, and Settings → Listing checks says which a listing type needs (FR-49).', null],
        'standards' => ['Standards', 'Reporting codes and standards a catalogue service can be tagged with. Shown on the service page (FR-120).', null],
        'reasons' => ['Reasons to send a listing back', 'Ready-made reasons moderators can add with one click when they ask for changes or take a listing down. They can still edit the text.', null],
    ];

    /** Who sees the lists: anyone who sees the settings, or may change the lists. */
    public static function visibleTo(User $user): bool
    {
        return $user->can(Permission::SettingsView->value) || $user->can(Permission::SettingsLists->value);
    }

    public static function exists(string $list): bool
    {
        return isset(self::LISTS[$list]);
    }

    /** Whether people type the stored value themselves (units: “t”, “kg”) instead of it being made from the name. */
    public static function typedSlug(string $list): bool
    {
        return $list === 'units';
    }

    public static function query(string $list): Builder
    {
        $model = self::LISTS[$list][2] ?? null;

        return ($model ? $model::query() : ListOption::where('list', $list))->orderBy('sort')->orderBy('id');
    }

    /** Every row, hidden ones too, in order. @return list<array{id: int, slug: string, name: string, hidden: bool}> */
    public static function rows(string $list): array
    {
        return Cache::rememberForever("apx.list.$list", fn () => self::query($list)->get(['id', 'slug', 'name', 'hidden'])
            ->map(fn ($r) => ['id' => $r->id, 'slug' => $r->slug, 'name' => $r->name, 'hidden' => (bool) $r->hidden])->all());
    }

    /** slug => name for a dropdown: the visible values, plus `$keep` (a record's current value) even if hidden. */
    public static function options(string $list, ?string $keep = null): array
    {
        return collect(self::rows($list))->filter(fn ($r) => ! $r['hidden'] || $r['slug'] === $keep)->pluck('name', 'slug')->all();
    }

    /** slug => name, hidden values too: for labels and filters over old records. */
    public static function names(string $list): array
    {
        return collect(self::rows($list))->pluck('name', 'slug')->all();
    }

    public static function name(string $list, ?string $slug): ?string
    {
        return $slug === null ? null : (self::names($list)[$slug] ?? null);
    }

    /** How many records use each value, by row id. A value in use can be hidden but not removed. */
    public static function usage(string $list): array
    {
        $bySlug = fn (array $counts) => collect(self::rows($list))->mapWithKeys(fn ($r) => [$r['id'] => (int) ($counts[$r['slug']] ?? 0)])->all();

        return match ($list) {
            'mineral-groups' => Mineral::query()->selectRaw('mineral_group_id, count(*) as n')->groupBy('mineral_group_id')->pluck('n', 'mineral_group_id')->map(fn ($n) => (int) $n)->all(),
            'listing-types' => Listing::withTrashed()->selectRaw('listing_type_id, count(*) as n')->groupBy('listing_type_id')->pluck('n', 'listing_type_id')->map(fn ($n) => (int) $n)->all(),
            'units' => $bySlug(collect(Listing::withTrashed()->whereNotNull('price_unit')->selectRaw('price_unit as u, count(*) as n')->groupBy('price_unit')->pluck('n', 'u'))
                ->mergeRecursive(Price::selectRaw('unit as u, count(*) as n')->groupBy('unit')->pluck('n', 'u'))
                ->map(fn ($n) => array_sum((array) $n))->all()),
            'services' => $bySlug(Consultation::withTrashed()->selectRaw('service, count(*) as n')->groupBy('service')->pluck('n', 'service')->all()),
            'service-categories' => $bySlug(Service::whereNotNull('category')->selectRaw('category, count(*) as n')->groupBy('category')->pluck('n', 'category')->all()),
            'payment-methods' => $bySlug(Listing::withTrashed()->whereNotNull('payment_methods')->pluck('payment_methods')->flatten()->countBy()->all()),
            'equipment-categories' => $bySlug(Listing::withTrashed()->whereNotNull('specs->category')->pluck('specs')->pluck('category')->filter()->countBy()->all()),
            'experts' => $bySlug(collect(Consultation::withTrashed()->whereNotNull('expert')->selectRaw('expert, count(*) as n')->groupBy('expert')->pluck('n', 'expert'))
                ->mergeRecursive(Profile::withTrashed()->whereNotNull('disciplines')->pluck('disciplines')->flatten()->countBy())
                ->map(fn ($n) => array_sum((array) $n))->all()),
            default => [],
        };
    }

    public static function forget(string $list): void
    {
        Cache::forget("apx.list.$list");
    }
}
