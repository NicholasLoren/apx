<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Support\Access\RoleGrants;
use App\Support\Auditor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;

#[Signature('apx:roles:reset {role?* : Role names; all built-in roles when empty} {--force}')]
#[Description('Restore the default permissions of built-in roles, undoing edits made on the roles screen')]
class ResetRoles extends Command
{
    public function handle(): int
    {
        $roles = $this->argument('role')
            ? array_map(fn (string $r) => Role::tryFrom($r) ?? throw new \InvalidArgumentException("Unknown role [{$r}]"), $this->argument('role'))
            : Role::cases();

        $names = implode(', ', array_map(fn (Role $r) => $r->label(), $roles));
        if (! $this->option('force') && ! confirm("Reset {$names} to their default permissions?")) {
            return self::FAILURE;
        }

        foreach ($roles as $role) {
            RoleGrants::reset($role);
            app(Auditor::class)->record('role.reset', meta: ['role' => $role->value], system: true);
        }

        $this->components->info("Reset {$names}.");

        return self::SUCCESS;
    }
}
