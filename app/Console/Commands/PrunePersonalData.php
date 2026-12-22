<?php

namespace App\Console\Commands;

use App\Models\Consultation;
use App\Models\Inquiry;
use App\Models\Invitation;
use App\Models\Listing;
use App\Models\Page;
use App\Models\User;
use App\Support\Identity\Kyc;
use App\Support\PersonalData;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Applies the retention schedule in config/privacy.php (docs/06-privacy.md).
 * Safe to run repeatedly: rows already handled are skipped. Scheduled daily.
 */
#[Signature('apx:prune-personal-data')]
#[Description('Anonymise, clear or delete personal data past its retention period')]
class PrunePersonalData extends Command
{
    public function handle(PersonalData $data): int
    {
        $consultations = $data->anonymiseConsultations(
            Consultation::withTrashed()->where('updated_at', '<', now()->subMonths(config('privacy.consultations_months'))),
        );

        // The one sanctioned change to audit rows (NFR-06): network details are
        // cleared after the retention period; the rows themselves stay. The
        // query builder skips AuditLog's no-update guard on purpose.
        $auditRows = DB::table('audit_logs')
            ->where('created_at', '<', now()->subDays(config('privacy.audit_network_days')))
            ->where(fn ($q) => $q->whereNotNull('ip')->orWhereNotNull('user_agent'))
            ->update(['ip' => null, 'user_agent' => null]);

        $users = 0;
        User::whereNull('email_verified_at')
            ->where('created_at', '<', now()->subDays(config('privacy.unverified_account_days')))
            ->chunkById(100, function ($chunk) use ($data, &$users) {
                foreach ($chunk as $user) {
                    $data->erase($user, 'unverified');
                    $users++;
                }
            });

        // D-10 / T-33: the trash is emptied after its retention period. A user
        // emptied from the trash is erased like a self-deletion.
        $cutoff = now()->subDays(config('privacy.trash_days'));
        $trashedUsers = 0;
        User::onlyTrashed()->where('deleted_at', '<', $cutoff)->chunkById(100, function ($chunk) use ($data, &$trashedUsers) {
            foreach ($chunk as $user) {
                $data->erase($user, 'trash_expired');
                $trashedUsers++;
            }
        });
        // One by one, so files sent with a request leave the disk too.
        $trashedConsultations = 0;
        Consultation::onlyTrashed()->where('deleted_at', '<', $cutoff)->each(function (Consultation $c) use (&$trashedConsultations) {
            $c->forceDelete();
            $trashedConsultations++;
        });
        // One by one, so each listing's photos and reports leave the disk too.
        $trashedListings = 0;
        Listing::onlyTrashed()->where('deleted_at', '<', $cutoff)->each(function (Listing $l) use (&$trashedListings) {
            $l->forceDelete();
            $trashedListings++;
        });
        $trashedPages = Page::onlyTrashed()->where('deleted_at', '<', $cutoff)->forceDelete();
        // A guest who never confirmed their enquiry: their details go after 30 days.
        $unconfirmed = Inquiry::whereNull('verified_at')->where('created_at', '<', now()->subDays(30))->forceDelete();

        $closed = now()->subDays(config('privacy.invitation_days'));
        $invitations = Invitation::where(fn ($q) => $q->where('accepted_at', '<', $closed)
            ->orWhere('revoked_at', '<', $closed)
            ->orWhere(fn ($q) => $q->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '<', $closed)))->delete();

        // FR-112: identity files of rejected, unanswered, expired or replaced checks.
        $kycFiles = app(Kyc::class)->pruneFiles();

        $notifications = DB::table('notifications')->where('created_at', '<', now()->subDays(config('privacy.notification_days')))->delete();
        // FR-130: the text message log (numbers and wording) goes with the notifications.
        $texts = DB::table('text_messages')->where('created_at', '<', now()->subDays(config('privacy.notification_days')))->delete();

        $this->components->twoColumnDetail('Old notifications deleted', (string) $notifications);
        $this->components->twoColumnDetail('Old text messages deleted', (string) $texts);
        $this->components->twoColumnDetail('Identity checks whose files were deleted', (string) $kycFiles);
        $this->components->twoColumnDetail('Consultations anonymised', (string) $consultations);
        $this->components->twoColumnDetail('Trashed accounts erased', (string) $trashedUsers);
        $this->components->twoColumnDetail('Trashed consultations deleted', (string) $trashedConsultations);
        $this->components->twoColumnDetail('Trashed listings deleted', (string) $trashedListings);
        $this->components->twoColumnDetail('Trashed Help articles deleted', (string) $trashedPages);
        $this->components->twoColumnDetail('Unconfirmed enquiries deleted', (string) $unconfirmed);
        $this->components->twoColumnDetail('Old invitations deleted', (string) $invitations);
        $this->components->twoColumnDetail('Audit rows network details cleared', (string) $auditRows);
        $this->components->twoColumnDetail('Unverified accounts deleted', (string) $users);

        return self::SUCCESS;
    }
}
