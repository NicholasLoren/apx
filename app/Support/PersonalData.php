<?php

namespace App\Support;

use App\Models\Consultation;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\OrderRating;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Profile;
use App\Models\ServiceOrder;
use App\Models\SourcingBrief;
use App\Models\User;
use App\Support\Exchange\Orders;
use App\Support\Finance\Payouts;
use App\Support\Identity\Kyc;
use App\Support\Work\ServiceOrders;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Export, anonymisation and erasure of a person's data (docs/06-privacy.md).
 * Used by the account page (Download my data, Delete my account) and by the
 * apx:prune-personal-data retention command.
 */
class PersonalData
{
    public const DELETED_NAME = 'Deleted user';

    public const REMOVED_DETAILS = "[removed at the user's request]";

    public function __construct(private Auditor $auditor) {}

    /** Everything we hold about the user, for the access / portability right. */
    public function export(User $user): array
    {
        return [
            'exported_at' => now()->toIso8601String(),
            // attributesToArray() leaves out the model's hidden fields
            // (password, remember_token, two-factor secret and recovery codes).
            'profile' => $user->attributesToArray(),
            'profile_photo' => $user->getFirstMedia('avatar')?->getFullUrl(),
            'roles' => $user->getRoleNames()->values()->all(),
            'text_messages' => DB::table('text_messages')->where('user_id', $user->id)->orderBy('id')->get(['to', 'body', 'status', 'created_at'])->toArray(),
            // FR-85: the bank account payouts go to, and the payouts themselves.
            'payout_bank_details' => Payouts::bankDetails($user),
            'payouts' => Payout::where('user_id', $user->id)->orderBy('id')->get(['reference', 'currency', 'gross_minor', 'commission_minor', 'amount_minor', 'status', 'sent_reference', 'sent_at', 'created_at'])->toArray(),
            'connected_sign_in' => $user->socialAccounts()->get(['provider', 'email', 'last_used_at', 'created_at'])->toArray(),
            'consultations' => Consultation::withTrashed()->with('media')->where('user_id', $user->id)->orderBy('id')->get()
                ->map(fn (Consultation $c) => [...$c->withoutRelations()->toArray(), 'files' => $c->media->map(fn ($m) => $m->name.'.'.$m->extension)->all()])->all(),
            'listings' => Listing::withTrashed()->with('type:id,slug', 'minerals:id,slug')->where('owner_id', $user->id)->orderBy('id')->get()
                ->map(fn (Listing $l) => $l->attributesToArray() + [
                    'type' => $l->type?->slug,
                    'minerals' => $l->minerals->pluck('slug')->all(),
                    'intents' => array_map(fn ($i) => $i->value, $l->intents()),
                    'files' => $l->media->map(fn ($m) => ['collection' => $m->collection_name, 'name' => $m->file_name, 'size' => $m->size])->all(),
                ])->all(),
            'enquiries_sent' => Inquiry::withTrashed()->where('user_id', $user->id)->orWhere('email', $user->email)->orderBy('id')
                ->get(['id', 'subject_type', 'subject_id', 'name', 'email', 'phone', 'body', 'created_at'])->toArray(),
            // Exchange orders: the terms both sides agreed, with the person's own messages and ratings.
            // Service orders (FR-70) the person asked for or delivered, with their timeline and any review.
            // Identity checks (FR-112): what was sent and decided. The files themselves are not exported back.
            'identity_checks' => $user->kycChecks()->get()->map->only(['kind', 'status', 'legal_name', 'id_type', 'id_expires_on', 'address_type', 'address_dated', 'company_name', 'registration_number', 'licence_number', 'submitted_at', 'decided_at', 'reason'])->all(),
            // Saved offers and followed sellers (FR-77).
            'saved_offers' => DB::table('saved_offers')->where('user_id', $user->id)->join('listings', 'listings.id', '=', 'saved_offers.listing_id')->pluck('listings.title')->all(),
            'followed_sellers' => DB::table('followed_sellers')->where('user_id', $user->id)->join('users', 'users.id', '=', 'followed_sellers.seller_id')->pluck('users.name')->all(),
            // Invoices and receipts (FR-81). Kept after erasure for the tax records.
            'invoices' => Invoice::where('client_id', $user->id)->orderBy('id')->get()->map->only(['number', 'client_name', 'client_details', 'currency', 'lines', 'subtotal_minor', 'vat_rate', 'vat_minor', 'total_minor', 'issued_on', 'due_on', 'status', 'paid_on', 'paid_method', 'paid_ref', 'void_reason'])->all(),
            // Sourcing briefs (FR-101) shared with the person, with their answers.
            'sourcing_briefs' => SourcingBrief::where('client_id', $user->id)->whereNotNull('shared_at')->with('candidates.profile:id,name')->get()
                ->map(fn ($b) => $b->only(['reference', 'title', 'brief', 'status', 'shared_at']) + ['candidates' => $b->candidates->map(fn ($c) => ['name' => $c->profile?->name, 'decision' => $c->decision, 'comment' => $c->comment])->all()])->all(),
            'service_orders' => ServiceOrder::withTrashed()->involving($user)->with('events', 'review')->orderBy('id')->get()
                ->map(fn (ServiceOrder $o) => $o->attributesToArray() + [
                    'timeline' => $o->events->map(fn ($e) => $e->only(['kind', 'body', 'created_at']) + ['mine' => $e->user_id === $user->id, 'files' => $e->getMedia('files')->pluck('file_name')->all()])->all(),
                    'review' => $o->review?->only(['rating', 'body', 'public_consent', 'created_at']),
                ])->all(),
            'orders' => Order::withTrashed()->involving($user)->with('proposals')->orderBy('id')->get()
                ->map(fn (Order $o) => $o->attributesToArray() + ['role' => $o->role($user), 'proposals' => $o->proposals->toArray()])->all(),
            'order_messages' => OrderMessage::where('user_id', $user->id)->with('media')->orderBy('id')->get()
                ->map(fn (OrderMessage $m) => ['order_id' => $m->order_id, 'body' => $m->body, 'created_at' => $m->created_at, 'files' => $m->media->pluck('file_name')->all()])->all(),
            'payments_recorded' => Payment::where('user_id', $user->id)->with('media')->orderBy('id')->get()
                ->map(fn (Payment $p) => $p->only(['payable_id', 'method', 'amount_minor', 'currency', 'status', 'psp_ref', 'paid_on', 'note', 'created_at']) + ['files' => $p->media->pluck('file_name')->all()])->all(),
            'order_ratings_given' => OrderRating::where('rater_id', $user->id)->get(['order_id', 'stars', 'comment', 'created_at'])->toArray(),
            'blocked_users' => DB::table('user_blocks')->where('blocker_id', $user->id)->pluck('blocked_id')->all(),
            // Expert and company profiles (FR-50, FR-51), with the enquiries they received.
            'profiles' => $user->profiles()->withTrashed()->with('minerals:id,slug', 'districts:id,slug', 'inquiries')->get()
                ->map(fn (Profile $p) => $p->attributesToArray() + [
                    'minerals' => $p->minerals->pluck('slug')->all(), 'districts' => $p->districts->pluck('slug')->all(),
                    'files' => $p->media->map(fn ($m) => ['collection' => $m->collection_name, 'name' => $m->file_name])->all(),
                    'enquiries_received' => $p->inquiries->map->only(['name', 'email', 'phone', 'body', 'intent', 'created_at'])->all(),
                    'services' => $p->services()->withTrashed()->get()->map->only(['title', 'scope', 'deliverables', 'information_needed', 'duration', 'price_minor', 'currency', 'status', 'created_at'])->all(),
                ])->all(),
            'notifications' => $user->notifications()->get(['type', 'data', 'read_at', 'created_at'])->toArray(),
            'audit_log' => DB::table('audit_logs')->where('actor_id', $user->id)->orderBy('id')->get()
                ->map(fn ($row) => ['meta' => json_decode((string) $row->meta, true)] + (array) $row)
                ->all(),
        ];
    }

    /**
     * Anonymise consultations in place: the request stays for counts, the
     * person behind it does not, nor do the files they sent. Returns the
     * number of rows changed.
     */
    public function anonymiseConsultations(Builder $query): int
    {
        $count = 0;

        (clone $query)->where('email', 'not like', 'deleted-%@invalid')
            ->select('id')->chunkById(500, function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    $consultation = Consultation::withTrashed()->find($row->id);
                    $consultation?->clearMediaCollection('files');
                    $count += Consultation::withTrashed()->whereKey($row->id)->update([
                        'name' => self::DELETED_NAME,
                        'email' => "deleted-{$row->id}@invalid",
                        'phone' => null,
                        'details' => self::REMOVED_DETAILS,
                        'preferred_at' => null,
                        'district_id' => null,
                        'user_id' => null,
                    ]);
                }
            });

        return $count;
    }

    /**
     * Erase an account (hard delete: an erasure request, not D-10 archiving).
     * The audit row keeps only the old id and has no actor: no name or email.
     */
    public function erase(User $user, string $reason = 'user_request'): void
    {
        DB::transaction(function () use ($user, $reason) {
            $this->anonymiseConsultations(Consultation::withTrashed()->where('user_id', $user->id));
            // Listings go with their photos and reports; enquiries the person sent go too.
            Listing::withTrashed()->where('owner_id', $user->id)->each(fn (Listing $l) => $l->forceDelete());
            Inquiry::withTrashed()->where('user_id', $user->id)->orWhere('email', $user->email)->forceDelete();
            // Profiles go with their logo, files, enquiries and memberships.
            $user->profiles()->withTrashed()->each(function (Profile $p) {
                $p->inquiries()->withTrashed()->forceDelete();
                $p->forceDelete();
            });
            // Orders stay for the other side, without the person's words or files (docs/06-privacy.md).
            app(Orders::class)->forgetParty($user);
            // Service orders stay with the other side as the record of the work; open requests are cancelled.
            app(ServiceOrders::class)->forgetParty($user);
            // Identity checks and their files go at once.
            app(Kyc::class)->forget($user);

            $user->syncRoles([]);
            $user->syncPermissions([]);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->notifications()->delete();
            DB::table('text_messages')->where('user_id', $user->id)->delete();

            $this->auditor->record('user.deleted', meta: ['user_id' => $user->id, 'reason' => $reason], system: true);

            $user->forceDelete(); // erasure, not the D-10 trash
        });
    }
}
