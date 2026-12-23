<?php

namespace App\Models;

use App\Enums\ConsultationStatus;
use App\Enums\MeetingMode;
use App\Notifications\ConsultationBooked;
use App\Support\Files\Disks;
use App\Support\Format;
use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Notification;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

#[Fillable(['user_id', 'name', 'email', 'phone', 'service', 'expert', 'details', 'preferred_at', 'mode', 'district_id', 'fee_shown', 'source'])]
class Consultation extends Model implements HasMedia
{
    use InteractsWithMedia, SoftDeletes;

    /** Files sent with the request (FR-60): private; the client and the team see them. */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files')->useDisk(Disks::private())
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
    }

    protected function casts(): array
    {
        return ['status' => ConsultationStatus::class, 'booked_for' => 'datetime', 'preferred_at' => 'datetime', 'mode' => MeetingMode::class];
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

    /** The professional asked for (FR-63), or null when the client left it to us. */
    public function expertLabel(): ?string
    {
        return Lists::name('experts', $this->expert) ?? $this->expert;
    }

    /** The time the client would like, not a booking: "Mon 4 Jan 2027, 09:00 EAT". */
    public function preferredTime(): ?string
    {
        return $this->preferred_at
            ? $this->preferred_at->timezone(setting('formats.timezone'))->format('D ').Format::dateTime($this->preferred_at).' '.Format::zone($this->preferred_at)
            : null;
    }

    /** "Online" or "In person, Kasese". */
    public function meeting(): ?string
    {
        return $this->mode ? $this->mode->label().($this->district ? ', '.$this->district->name : '') : null;
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
