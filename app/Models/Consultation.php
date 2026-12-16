<?php

namespace App\Models;

use App\Enums\ConsultationStatus;
use App\Notifications\ConsultationBooked;
use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

#[Fillable(['user_id', 'name', 'email', 'service', 'details', 'source'])]
class Consultation extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['status' => ConsultationStatus::class, 'booked_for' => 'datetime'];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** Who hears about new requests: active team members who may work on every consultation. */
    public static function team(): Collection
    {
        try {
            return User::permission('consultations.update')->whereNull('suspended_at')->get()->filter->isTeamMember()->values();
        } catch (PermissionDoesNotExist) {
            return new Collection; // permissions not seeded yet: nobody to tell
        }
    }

    /** Tell the client about a booking or a new time: their account, or the email a guest gave. */
    public function notifyBooked(bool $moved): void
    {
        $notification = new ConsultationBooked($this, $moved);
        $this->user ? $this->user->notify($notification) : Notification::route('mail', [$this->email => $this->name])->notify($notification);
    }

    public function serviceLabel(): string
    {
        return Lists::name('services', $this->service) ?? ucfirst(str_replace('-', ' ', $this->service));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
