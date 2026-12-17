<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * One audit row (NFR-06). Append-only: write it with App\Support\Auditor,
 * never update or delete it.
 */
#[Fillable(['actor_id', 'action', 'subject_type', 'subject_id', 'meta', 'ip', 'user_agent'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log rows cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit log rows cannot be deleted.'));
    }

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed(); // trashed actors keep their name
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** A short sentence for activity feeds: "approved a listing", plus a detail line such as its title. */
    public function describe(): array
    {
        [$area, $verb] = array_pad(explode('.', $this->action, 2), 2, '');
        $known = [
            'listing.approved' => 'approved a listing', 'listing.rejected' => 'asked for changes to a listing',
            'listing.taken_down' => 'took down a listing', 'listing.submitted' => 'submitted a listing for review',
            'listing.withdrawn' => 'withdrew a listing', 'listing.trashed' => 'moved a listing to the trash',
            'listing.created' => 'created a listing', 'consultation.updated' => 'updated a consultation',
            'consultation.trashed' => 'moved a consultation to the trash', 'invitation.sent' => 'sent an invitation',
            'invitation.resent' => 'resent an invitation', 'invitation.revoked' => 'revoked an invitation',
            'invitation.accepted' => 'accepted an invitation', 'role_request.approved' => 'approved a role request',
            'role_request.rejected' => 'turned down a role request', 'user.roles_changed' => 'changed roles',
            'user.trashed' => 'moved a user to the trash', 'user.deleted' => 'deleted an account',
            'location.county_retired' => 'retired a county', 'location.district_created' => 'added a district',
            'location.counties_moved' => 'moved counties to another district',
            'listing.restored' => 'restored a listing', 'consultation.restored' => 'restored a consultation',
            'export.created' => 'exported a list', 'export.downloaded' => 'downloaded an export', 'user.restored' => 'restored a user', 'user.suspended' => 'suspended a user', 'user.reactivated' => 'reactivated a user',
            'mineral.created' => 'added a mineral to the atlas', 'mineral.updated' => 'edited atlas content',
            'mineral.deleted' => 'removed a mineral from the atlas', 'mineral.photo_changed' => 'changed an atlas photo',
            'price.recorded' => 'recorded a price', 'price.corrected' => 'corrected a price', 'price.removed' => 'removed a price',
            'price.samples_removed' => 'removed sample prices',
            'price.quoted' => 'set a manual price quote', 'price.quote_ended' => 'ended a manual price quote',
            'mineral.demand_updated' => 'updated reported demand', 'mineral.demand_cleared' => 'removed reported demand', 'list.added' => 'added a dropdown value', 'list.renamed' => 'renamed a dropdown value',
            'list.reordered' => 'reordered a dropdown list', 'list.hidden' => 'hid a dropdown value', 'list.shown' => 'showed a dropdown value again',
            'list.removed' => 'removed a dropdown value',
            'service.created' => 'added a service', 'service.updated' => 'edited a service', 'service.reordered' => 'reordered the services',
            'service.deleted' => 'removed a service',
            'page.created' => 'added a Help article', 'page.saved' => 'saved a page draft', 'page.published' => 'published a page',
            'page.unpublished' => 'took a Help article off the site', 'page.draft_discarded' => 'discarded a page draft',
            'page.reordered' => 'reordered Help articles', 'page.trashed' => 'moved a Help article to the trash', 'page.restored' => 'restored a Help article',
        ];
        $meta = $this->meta ?? [];
        $detail = $meta['title'] ?? $meta['email'] ?? $meta['county'] ?? (isset($meta['role']) ? str_replace('_', ' ', ucfirst((string) $meta['role'])) : null);

        return [$known[$this->action] ?? trim(str_replace('_', ' ', "{$verb} {$area}")), is_string($detail) ? $detail : null];
    }
}
