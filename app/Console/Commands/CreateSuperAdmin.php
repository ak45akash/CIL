<?php

namespace App\Console\Commands;

use App\Enums\StaffRole;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('cil:create-super-admin {--name=} {--email=}')]
#[Description('Create a Super Admin account (prompts for the password; never pass it as an argument)')]
class CreateSuperAdmin extends Command
{
    public function handle(): int
    {
        $this->callSilently('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);

        $name = $this->option('name') ?: text('Name', required: true);
        $email = strtolower($this->option('email') ?: text('Email', required: true));
        $password = password('Password (min. 12 characters)', required: true);

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', Password::min(12)->letters()->numbers()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->saveQuietly();
        $user->assignRole(StaffRole::SuperAdmin->value);

        $this->info("Super Admin {$email} created. Sign in at ".url('/admin'));

        return self::SUCCESS;
    }
}
