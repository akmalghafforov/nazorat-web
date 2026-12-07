<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'nazorat:create-admin {email} {--name=Администратор}';

    protected $description = 'Create a super administrator account (asks for the password interactively)';

    public function handle(): int
    {
        $email = $this->argument('email');
        $password = $this->secret('Password (at least 12 characters)');
        $confirm = $this->secret('Repeat password');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $this->option('name'),
            'email' => $email,
            'password' => $password,
        ]);
        $user->assignRole(Role::SuperAdmin->value);

        $this->info("Super administrator {$email} created.");

        return self::SUCCESS;
    }
}
