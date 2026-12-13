<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

function seedRoles(): void
{
    // Run the seeder directly: db:seed asks for confirmation in production-env tests.
    app(RolesAndPermissionsSeeder::class)->run();
}

function userWithRole(Role $role, bool $verified = true): User
{
    seedRoles();

    $user = User::factory()->create($verified ? [] : ['email_verified_at' => null]);
    $user->assignRole($role->value);

    return $user;
}
