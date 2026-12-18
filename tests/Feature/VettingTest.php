<?php

use App\Enums\Role;
use App\Livewire\Dashboard\ListingRecord;
use App\Livewire\Dashboard\VettingRules;
use App\Models\AuditLog;
use App\Support\Marketplace\Listings;
use App\Support\Marketplace\Vetting;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('admins set which checks a listing type needs; the listing shows each by name, done or not', function () {
    $listing = settingsListing();
    $admin = userWithRole(Role::Admin);
    $staff = userWithRole(Role::Staff);

    Livewire::actingAs($admin)->test(VettingRules::class)->set('types.ore', ['licence', 'assay'])->call('save')->assertHasNoErrors();
    expect(Vetting::required($listing->fresh()))->toBe(['licence', 'assay']);

    $this->get(route('marketplace.show', $listing->slug))->assertSee('Checks on this listing')->assertSee('Licence')->assertSee('not checked yet')->assertDontSee('vetted');

    Livewire::actingAs($staff)->test(ListingRecord::class, ['listing' => $listing])
        ->set('checkKind', 'assay')->set('checkedBy', 'laboratory')->set('checkerName', 'SGS Kampala')->set('reference', 'KLA-2291')
        ->set('checkedOn', now()->subDays(3)->toDateString())->call('recordCheck')->assertHasNoErrors();

    $this->get(route('marketplace.show', $listing->slug))->assertSee('by SGS Kampala on');
    expect(AuditLog::where('action', 'listing.check_recorded')->count())->toBe(1);
});

test('a check can expire or be withdrawn, with an audited reason', function () {
    $listing = settingsListing();
    $staff = userWithRole(Role::Staff);
    $check = app(Vetting::class)->record($staff, $listing, ['kind' => 'inspection', 'checked_by' => 'apxtract', 'checked_on' => now()->subYear()->toDateString(), 'expires_on' => now()->subDay()->toDateString()]);
    expect(collect(Vetting::summary($listing))->firstWhere('kind', 'inspection')['state'])->toBe('expired');

    $other = app(Vetting::class)->record($staff, $listing, ['kind' => 'licence', 'checked_on' => now()->toDateString()]);
    app(Vetting::class)->withdraw($staff, $other, 'The licence was cancelled by the ministry.');
    expect(collect(Vetting::summary($listing))->firstWhere('kind', 'licence'))->toBeNull()
        ->and(AuditLog::where('action', 'listing.check_withdrawn')->exists())->toBeTrue();

    // Sellers cannot check their own listing, and a named lab is required.
    expect(fn () => app(Vetting::class)->record($listing->owner, $listing, ['kind' => 'assay']))->toThrow(AuthorizationException::class);
    expect(fn () => app(Vetting::class)->record($staff, $listing, ['kind' => 'assay', 'checked_by' => 'laboratory']))->toThrow(ValidationException::class);
});

test('seller identity shows from the seller identity check', function () {
    $listing = settingsListing();
    $listing->owner->forceFill(['identity_verified_at' => now()])->save();
    $this->get(route('marketplace.show', $listing->slug))->assertSee('Seller identity')->assertSee('by '.config('app.name'));
});

test('admins set the documents a listing type needs; a listing without them cannot be submitted (FR-49)', function () {
    $listing = settingsListing();
    $type = $listing->type->slug;
    Livewire::actingAs(userWithRole(Role::Admin))->test(VettingRules::class)->set("documents.$type", ['assay-certificate'])->call('save')->assertHasNoErrors();

    expect(Listings::missing($listing->fresh()))->toContain('a PDF of the assay certificate');

    $pdf = UploadedFile::fake()->createWithContent('assay.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    $listing->addMedia($pdf->getRealPath())->usingFileName('assay.pdf')->withCustomProperties(['kind' => 'other'])->toMediaCollection('documents');
    expect(Listings::missing($listing->fresh()))->toContain('a PDF of the assay certificate');

    $media = $listing->fresh()->getMedia('documents')->first();
    $media->setCustomProperty('kind', 'assay-certificate')->save();
    expect(Listings::missing($listing->fresh()))->not->toContain('a PDF of the assay certificate');
});
