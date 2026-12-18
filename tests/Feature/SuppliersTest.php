<?php

use App\Enums\Role;
use App\Livewire\Dashboard\ProfileForm;
use App\Livewire\Suppliers\Browse;
use App\Models\Profile;
use App\Support\Lists\Lists;
use App\Support\Network\Profiles;
use Database\Seeders\ListOptionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function liveSupplier(array $attrs = []): Profile
{
    $owner = userWithRole(Role::EquipmentSupplier);

    return liveProfile($owner, $attrs + ['name' => 'Kampala Drilling Supplies', 'disciplines' => ['drilling-rigs'], 'years_experience' => 7], 'supplier');
}

test('an equipment supplier creates a supplier profile; others cannot', function () {
    app(ListOptionsSeeder::class)->run();
    $supplier = userWithRole(Role::EquipmentSupplier);
    Livewire::actingAs($supplier)->test(ProfileForm::class)->assertSee('An equipment supplier')->call('create', 'supplier')->assertSet('kind', 'supplier')
        ->assertSee('Equipment you supply');

    $pro = userWithRole(Role::Professional);
    Livewire::actingAs($pro)->test(ProfileForm::class)->assertDontSee('An equipment supplier');
    expect(fn () => app(Profiles::class)->create($pro, 'supplier'))->toThrow(ValidationException::class);
});

test('the supplier directory lists live suppliers, filters by equipment and district, and keeps them out of the experts index', function () {
    $s = liveSupplier();
    $expert = liveProfile();
    $category = collect(Lists::options('equipment-categories'))->keys()->first();
    $s->update(['disciplines' => [$category]]);

    $this->get(route('suppliers'))->assertOk()->assertSee('Kampala Drilling Supplies')->assertDontSee($expert->name);
    Livewire::test(Browse::class)->set('category', $category)->assertSee('Kampala Drilling Supplies');
    Livewire::test(Browse::class)->set('district', 'nowhere')->assertSee('No suppliers match');
    $this->get(route('experts'))->assertDontSee('Kampala Drilling Supplies');
    $this->get(route('experts.show', $s))->assertOk()->assertSee('Equipment suppliers');
});
