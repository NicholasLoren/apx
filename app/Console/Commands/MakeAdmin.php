<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('apx:make-admin {email?} {--name=} {--super : Make a super admin (D-07); keep at least two}')]
#[Description('Create an Admin or Super admin account, or give an existing account that role')]
class MakeAdmin extends Command
{
    public function handle(): int
    {
        $role = $this->option('super') ? Role::SuperAdmin : Role::Admin;

        $email = $this->argument('email') ?? text('Email', required: true, validate: ['email' => 'email']);

        if ($user = User::where('email', $email)->first()) {
            $user->assignRole($role->value);
            $this->components->info("{$email} now has the {$role->label()} role.");

            return self::SUCCESS;
        }

        $name = $this->option('name') ?? text('Name', required: true);
        $secret = password('Password (min 12 characters)', required: true, validate: ['password' => 'min:12']);

        $validator = Validator::make(compact('email', 'name'), ['email' => 'email|max:255', 'name' => 'max:255']);
        if ($validator->fails()) {
            $this->components->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::create(['name' => $name, 'email' => $email, 'password' => $secret]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($role->value);

        $this->components->info("{$role->label()} {$email} created.");

        return self::SUCCESS;
    }
}
