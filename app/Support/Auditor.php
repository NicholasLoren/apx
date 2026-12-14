<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Writes the audit log (NFR-06): listing publish, KYC decision, price
 * override, payment state change, role change, impersonation and exports.
 *
 *     app(Auditor::class)->record('listing.published', $listing, ['from' => 'pending']);
 *
 * Actions are named `resource.verb`. The actor is the signed-in user unless
 * one is given (null for system jobs). Never put secrets or file contents in meta.
 */
class Auditor
{
    public function __construct(private Request $request) {}

    /** Pass `system: true` to record no actor even when someone is signed in (e.g. an erasure). */
    public function record(string $action, ?Model $subject = null, array $meta = [], ?Model $actor = null, bool $system = false): AuditLog
    {
        $actor = $system ? null : ($actor ?? Auth::user());

        return AuditLog::create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'meta' => $meta ?: null,
            'ip' => app()->runningInConsole() ? null : $this->request->ip(),
            'user_agent' => app()->runningInConsole() ? null : Str::limit((string) $this->request->userAgent(), 252),
        ]);
    }
}
