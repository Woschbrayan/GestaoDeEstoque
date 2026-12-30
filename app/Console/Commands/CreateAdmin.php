<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('app:create-admin {email} {--name=Administrator}')]
#[Description('Creates an administrator, or promotes an existing user')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));
        if ($user) {
            $user->update(['role' => Role::Admin, 'active' => true]);
            $this->info('The user is now an administrator.');

            return self::SUCCESS;
        }

        $data = ['email' => $this->argument('email'), 'password' => $this->secret('Password')];
        $validator = Validator::make($data, ['email' => ['required', 'email', 'max:190'], 'password' => ['required', Password::defaults()]]);
        if ($validator->fails()) {
            $this->error(implode("\n", $validator->errors()->all()));

            return self::FAILURE;
        }
        User::create([...$data, 'name' => $this->option('name'), 'role' => Role::Admin]);
        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
