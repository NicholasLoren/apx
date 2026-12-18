<?php

use App\Enums\Role;
use App\Livewire\Dashboard\NewServiceOrder;
use App\Livewire\Dashboard\ProfileForm;
use App\Livewire\Dashboard\ProfileReview;
use App\Models\Profile;
use App\Models\ProviderService;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Notifications\ProviderServiceDecided;
use App\Support\Network\ProviderServices;
use App\Support\Settings\Settings;
use Database\Seeders\ServicesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function draftService(Profile $profile, array $attrs = []): ProviderService
{
    return app(ProviderServices::class)->save($profile->owner, $profile, null, $attrs + [
        'title' => 'Grade control sampling', 'scope' => 'Channel and chip sampling of active faces, QA/QC with blanks and duplicates, chain of custody to the lab.',
        'deliverables' => 'Sample register, assay table and a short memo.', 'duration' => '2 weeks', 'price_minor' => 250000, 'currency' => 'USD',
    ]);
}

test('a provider adds a service, submits it, staff approve, and it shows on the profile and can be ordered', function () {
    Notification::fake();
    $profile = liveProfile();
    $staff = userWithRole(Role::Staff);
    $client = userWithRole(Role::Client);

    Livewire::actingAs($profile->owner)->test(ProfileForm::class, ['kind' => 'individual'])->set('tab', 'services')
        ->call('editService', 0)->set('svc.title', 'Grade control sampling')
        ->set('svc.scope', 'Channel and chip sampling of active faces, QA/QC with blanks and duplicates.')
        ->set('svc.deliverables', 'Sample register and assay table.')->set('svc.price', '2500')->set('svc.currency', 'USD')
        ->call('saveService', true)->assertHasNoErrors();

    $service = ProviderService::sole();
    expect($service->status)->toBe('pending')->and($service->price_minor)->toBe(250000);
    auth()->forgetGuards();
    $this->get(route('experts.service', [$profile, $service->slug]))->assertNotFound();

    Livewire::actingAs($staff)->test(ProfileReview::class)->set('show', 'services')->assertSee('Grade control sampling')
        ->call('selectService', $service->id)->call('approveService')->assertHasNoErrors();
    expect($service->fresh()->status)->toBe('published');
    Notification::assertSentTo($profile->owner, ProviderServiceDecided::class);

    auth()->forgetGuards();
    $this->get(route('experts.show', $profile))->assertSee('Grade control sampling')->assertSee($service->url());
    $this->get($service->url())->assertOk()->assertSee('What you receive');

    Livewire::actingAs($client)->withQueryParams(['service' => $service->id])->test(NewServiceOrder::class)
        ->assertSee('Grade control sampling')->set('requirements', 'Three faces at our Kasese pit, start in February.')->call('submit')->assertRedirect();
    $order = ServiceOrder::sole();
    expect($order->assignee_id)->toBe($profile->user_id)->and($order->provider_service_id)->toBe($service->id)->and($order->price_minor)->toBe(250000);
});

test('changing the price or scope of a live service sends it back to review', function () {
    $profile = liveProfile();
    $service = draftService($profile);
    $service->update(['status' => 'published', 'published_at' => now()]);

    app(ProviderServices::class)->save($profile->owner, $profile, $service->fresh(), ['duration' => '3 weeks']);
    expect($service->fresh()->status)->toBe('published');
    app(ProviderServices::class)->save($profile->owner, $profile, $service->fresh(), ['price_minor' => 300000]);
    expect($service->fresh()->status)->toBe('pending');
});

test('only live, verified providers can submit, others cannot touch it, and rejection carries a reason', function () {
    app(Settings::class)->save(['kyc.open' => true, 'kyc.enforce' => true]);
    $profile = liveProfile();
    $service = draftService($profile);
    expect(fn () => app(ProviderServices::class)->submit($profile->owner, $service))->toThrow(ValidationException::class, 'Verify your identity');

    $profile->owner->forceFill(['identity_verified_at' => now()])->save();
    app(ProviderServices::class)->submit($profile->owner->fresh(), $service);
    expect(fn () => app(ProviderServices::class)->approve($profile->owner, $service->fresh()))->toThrow(AuthorizationException::class);
    expect(fn () => app(ProviderServices::class)->save(userWithRole(Role::Professional), $profile, $service->fresh(), ['title' => 'Mine now']))->toThrow(AuthorizationException::class);

    $staff = userWithRole(Role::Staff);
    expect(fn () => app(ProviderServices::class)->reject($staff, $service->fresh(), 'no'))->toThrow(ValidationException::class);
    app(ProviderServices::class)->reject($staff, $service->fresh(), 'Remove the phone number from the scope.');
    expect($service->fresh()->status)->toBe('rejected')->and($service->fresh()->review_note)->toContain('phone number');
});

test('the catalogue service page lists providers who offer it', function () {
    $this->seed(ServicesSeeder::class);
    $catalogue = Service::published()->first();
    $profile = liveProfile();
    $service = draftService($profile, ['service_id' => $catalogue->id]);
    $service->update(['status' => 'published', 'published_at' => now()]);

    $this->get(route('services.show', $catalogue->slug))->assertOk()->assertSee('Also offered by providers')->assertSee('Grade control sampling');
});
