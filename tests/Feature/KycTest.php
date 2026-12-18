<?php

use App\Enums\KycStatus;
use App\Enums\ListingStatus;
use App\Enums\Role;
use App\Livewire\Dashboard\Identity;
use App\Livewire\Dashboard\KycReview;
use App\Models\AuditLog;
use App\Models\KycCheck;
use App\Models\User;
use App\Notifications\KycUpdated;
use App\Support\Identity\Kyc;
use App\Support\Marketplace\Listings;
use App\Support\Network\Profiles;
use App\Support\PersonalData;
use App\Support\Settings\Settings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function openKyc(bool $enforce = false): void
{
    app(Settings::class)->save(['kyc.open' => true, 'kyc.enforce' => $enforce]);
}

function sendCheck(User $user): KycCheck
{
    Livewire::actingAs($user)->test(Identity::class)
        ->set('legalName', 'Grace Atim')->set('idType', 'passport')->set('idExpiresOn', now()->addYears(3)->toDateString())
        ->set('addressType', 'bank-statement')->set('addressDated', now()->subWeeks(2)->toDateString())
        ->set('selfie', UploadedFile::fake()->image('me.jpg', 600, 600))
        ->set('identity', UploadedFile::fake()->image('passport.jpg', 900, 600))
        ->set('address', UploadedFile::fake()->createWithContent('statement.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"))
        ->call('submit')->assertHasNoErrors();

    return $user->kycChecks()->latest('id')->first();
}

beforeEach(fn () => Storage::fake('local'));

test('nothing changes while identity checks are closed', function () {
    $user = userWithRole(Role::Lister);
    expect(Kyc::open())->toBeFalse();
    $this->actingAs($user)->get(route('dashboard.identity'))->assertOk()->assertSee('Identity checks open soon');
    $this->actingAs($user)->get(route('dashboard'))->assertDontSee('Verify your identity');
    expect(fn () => app(Kyc::class)->submit($user, [], []))->toThrow(ValidationException::class);
});

test('a person sends a check; files are encrypted; an officer opens them (audited) and verifies', function () {
    Notification::fake();
    openKyc();
    seedRoles();
    $user = userWithRole(Role::Professional);
    $officer = userWithRole(Role::KycOfficer);

    $this->actingAs($user)->get(route('dashboard'))->assertSee('Verify your identity');
    $check = sendCheck($user);
    expect($check->status)->toBe(KycStatus::Pending)->and($check->files)->toHaveCount(3);
    Notification::assertSentTo($officer, KycUpdated::class, fn ($n) => $n->forTeam);

    // Stored encrypted: the bytes on disk are not the upload.
    $file = $check->files->firstWhere('kind', 'address');
    expect(Storage::disk('local')->get($file->path))->not->toContain('%PDF')->and($file->contents())->toStartWith('%PDF');

    // Only KYC permission opens files, and each opening is recorded.
    $this->actingAs($user)->get(route('dashboard.kyc.file', $file))->assertForbidden();
    $this->actingAs(userWithRole(Role::Staff))->get(route('dashboard.kyc.file', $file))->assertForbidden();
    $this->actingAs($officer)->get(route('dashboard.kyc.file', $file))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    expect(AuditLog::where('action', 'kyc.file_opened')->count())->toBe(1);

    // A second check cannot be sent while one is pending.
    expect(fn () => app(Kyc::class)->submit($user, ['kind' => 'person'], []))->toThrow(ValidationException::class);

    Livewire::actingAs($officer)->test(KycReview::class)->call('select', $check->id)->call('decide', 'rejected')->assertHasErrors('reason');
    Livewire::actingAs($officer)->test(KycReview::class)->call('select', $check->id)->call('decide', 'verified')->assertHasNoErrors();
    expect($check->fresh()->status)->toBe(KycStatus::Verified)->and($user->fresh()->identity_verified_at)->not->toBeNull();
    Notification::assertSentTo($user, KycUpdated::class, fn ($n) => $n->event === 'verified');
});

test('officers cannot decide their own check, and asking for more information shows the reason', function () {
    Notification::fake();
    openKyc();
    $officer = userWithRole(Role::KycOfficer);
    $other = userWithRole(Role::KycOfficer);
    $own = sendCheck($officer);
    expect(fn () => app(Kyc::class)->decide($officer, $own, 'verified', null))->toThrow(AuthorizationException::class);

    app(Kyc::class)->decide($other, $own, 'more_info', 'The proof of address is cut off at the bottom.');
    $this->actingAs($officer)->get(route('dashboard.identity'))->assertSee('More information needed')->assertSee('cut off at the bottom');
});

test('when enforced, listings and profiles need a verified identity', function () {
    openKyc(enforce: true);
    $listing = settingsListing();
    $listing->forceFill(['status' => ListingStatus::Draft])->save();
    $owner = $listing->owner;
    expect(fn () => app(Listings::class)->submit($owner, $listing))
        ->toThrow(ValidationException::class, 'Verify your identity before you submit a listing');

    // Once verified, the identity gate is passed (the listing's own checks come next).
    $owner->forceFill(['identity_verified_at' => now()])->save();
    expect(fn () => app(Listings::class)->submit($owner->fresh(), $listing->fresh()))->toThrow(ValidationException::class, 'Add what you offer');

    $pro = userWithRole(Role::Professional);
    $profile = app(Profiles::class)->create($pro, 'individual');
    expect(fn () => app(Profiles::class)->submit($pro, $profile))->toThrow(ValidationException::class, 'Verify your identity before you publish your profile');
});

test('expiry reminders, expiry, file retention and erasure', function () {
    Notification::fake();
    openKyc();
    $user = userWithRole(Role::Client);
    $officer = userWithRole(Role::KycOfficer);
    $check = sendCheck($user);
    app(Kyc::class)->decide($officer, $check, 'verified', null);

    $check->update(['id_expires_on' => now()->addDays(10)->toDateString()]);
    expect(app(Kyc::class)->expiries())->toBe(['reminded' => 1, 'expired' => 0]);
    expect(app(Kyc::class)->expiries())->toBe(['reminded' => 0, 'expired' => 0]); // once

    $this->travelTo(now()->addDays(11));
    expect(app(Kyc::class)->expiries()['expired'])->toBe(1);
    expect($check->fresh()->status)->toBe(KycStatus::Expired)->and($user->fresh()->identity_verified_at)->toBeNull();

    $this->travelTo(now()->addDays(91));
    expect(app(Kyc::class)->pruneFiles())->toBe(1);
    expect($check->fresh()->files)->toHaveCount(0)->and(Storage::disk('local')->allFiles('kyc'))->toBe([]);

    $this->travelBack();
    $second = sendCheck($user);
    expect(app(PersonalData::class)->export($user)['identity_checks'])->toHaveCount(2);
    app(PersonalData::class)->erase($user);
    expect(KycCheck::count())->toBe(0)->and(Storage::disk('local')->allFiles('kyc'))->toBe([]);
});

test('the new roles exist with their grants, and staff no longer decide KYC', function () {
    seedRoles();
    expect(userWithRole(Role::KycOfficer)->can('kyc.decide'))->toBeTrue()
        ->and(userWithRole(Role::Staff)->can('kyc.decide'))->toBeFalse()
        ->and(userWithRole(Role::Staff)->can('kyc.view'))->toBeFalse()
        ->and(userWithRole(Role::FinanceOfficer)->can('orders.resolve'))->toBeTrue()
        ->and(userWithRole(Role::EquipmentSupplier)->can('listings.create'))->toBeTrue();
});
