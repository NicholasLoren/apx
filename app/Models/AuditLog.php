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
            'listing.approved' => __('approved a listing'), 'listing.rejected' => __('asked for changes to a listing'),
            'listing.taken_down' => __('took down a listing'), 'listing.submitted' => __('submitted a listing for review'),
            'listing.withdrawn' => __('withdrew a listing'), 'listing.trashed' => __('moved a listing to the trash'),
            'listing.created' => __('created a listing'), 'consultation.updated' => __('updated a consultation'),
            'consultation.trashed' => __('moved a consultation to the trash'), 'invitation.sent' => __('sent an invitation'),
            'invitation.resent' => __('resent an invitation'), 'invitation.revoked' => __('revoked an invitation'),
            'invitation.accepted' => __('accepted an invitation'), 'role_request.approved' => __('approved a role request'),
            'role_request.rejected' => __('turned down a role request'), 'user.roles_changed' => __('changed roles'),
            'user.trashed' => __('moved a user to the trash'), 'user.deleted' => __('deleted an account'),
            'location.county_retired' => __('retired a county'), 'location.district_created' => __('added a district'),
            'location.counties_moved' => __('moved counties to another district'),
            'listing.restored' => __('restored a listing'), 'consultation.restored' => __('restored a consultation'),
            'export.created' => __('exported a list'), 'export.downloaded' => __('downloaded an export'), 'user.restored' => __('restored a user'), 'user.suspended' => __('suspended a user'), 'user.reactivated' => __('reactivated a user'),
            'mineral.created' => __('added a mineral to the atlas'), 'mineral.updated' => __('edited atlas content'),
            'mineral.deleted' => __('removed a mineral from the atlas'), 'mineral.photo_changed' => __('changed an atlas photo'),
            'price.recorded' => __('recorded a price'), 'price.corrected' => __('corrected a price'), 'price.removed' => __('removed a price'),
            'price.samples_removed' => __('removed sample prices'),
            'price.quoted' => __('set a manual price quote'), 'price.quote_ended' => __('ended a manual price quote'),
            'mineral.demand_updated' => __('updated reported demand'), 'mineral.demand_cleared' => __('removed reported demand'), 'list.added' => __('added a dropdown value'), 'list.renamed' => __('renamed a dropdown value'),
            'list.reordered' => __('reordered a dropdown list'), 'list.hidden' => __('hid a dropdown value'), 'list.shown' => __('showed a dropdown value again'),
            'list.removed' => __('removed a dropdown value'),
            'service.created' => __('added a service'), 'service.updated' => __('edited a service'), 'service.reordered' => __('reordered the services'),
            'service.deleted' => __('removed a service'),
            'page.created' => __('added a Help article'), 'page.saved' => __('saved a page draft'), 'page.published' => __('published a page'),
            'page.unpublished' => __('took a Help article off the site'), 'page.draft_discarded' => __('discarded a page draft'),
            'backup.started' => __('started a backup'), 'backup.downloaded' => __('downloaded a backup'),
            'page.reordered' => __('reordered Help articles'), 'page.trashed' => __('moved a Help article to the trash'), 'page.restored' => __('restored a Help article'),
        ];
        $meta = $this->meta ?? [];
        $detail = $meta['title'] ?? $meta['file'] ?? $meta['email'] ?? $meta['county'] ?? (isset($meta['role']) ? str_replace('_', ' ', ucfirst((string) $meta['role'])) : null);

        return [$known[$this->action] ?? trim(str_replace('_', ' ', "{$verb} {$area}")), is_string($detail) ? $detail : null];
    }
}
