<?php

use App\Enums\Role;
use App\Livewire\Dashboard\Reports;
use App\Models\ServiceOrder;
use App\Models\User;
use Livewire\Livewire;

test('reports count records by period; money needs the finance permission; export is a CSV', function () {
    $this->travelTo(now()->setDate(2026, 12, 15));
    $admin = userWithRole(Role::Admin);
    User::factory()->count(2)->create(['created_at' => now()->setDate(2026, 11, 3)]);
    ServiceOrder::create(['reference' => 'SRV-TESTAAAA', 'type' => 'custom', 'status' => 'approved', 'title' => 'Report', 'client_id' => $admin->id,
        'price_minor' => 250000, 'currency' => 'USD', 'approved_at' => now()->setDate(2026, 11, 20)]);

    $c = Livewire::actingAs($admin)->test(Reports::class)->assertSee('Nov 2026')->assertSee('People who signed up')->assertSee('$2,500');
    $report = app(App\Support\Reports\Reports::class)->build('month', now()->setDate(2026, 11, 1)->toImmutable(), now()->toImmutable(), false);
    expect($report['rows']['users']['values'][0])->toBe(2)->and($report['rows']['services']['total'])->toBe(1)
        ->and(collect($report['rows'])->keys()->contains(fn ($k) => str_starts_with($k, 'service_fees')))->toBeFalse();

    // An analyst-like role without finance.view sees counts only.
    $staff = userWithRole(Role::Staff);
    $staff->givePermissionTo('reports.view');
    Livewire::actingAs($staff)->test(Reports::class)->assertSee('People who signed up')->assertDontSee('$2,500')->assertSee('Money figures need the finance permission');

    $res = $this->actingAs($admin)->get(route('dashboard.reports.export', ['grain' => 'quarter', 'from' => '2026-10-01', 'to' => '2026-12-15']));
    $res->assertOk();
    expect($res->streamedContent())->toContain('2026 Q4')->toContain('People who signed up');

    Livewire::actingAs(userWithRole(Role::Client))->test(Reports::class)->assertForbidden();
    $this->travelBack();
});
