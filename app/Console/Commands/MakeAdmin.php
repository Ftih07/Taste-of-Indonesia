<?php

namespace App\Console\Commands;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Create the first admin on a new server (DatabaseSeeder's admin@example.com
 * is for local installs only), or give an existing account admin access.
 */
class MakeAdmin extends Command
{
    protected $signature = 'users:make-admin {email} {--name= : Name for a new account}';

    protected $description = 'Create a superadmin account, or promote an existing user to superadmin';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $password = (string) $this->secret('Password for the new account (min. 8 characters, letters and numbers)');
            $check = Validator::make(['password' => $password], ['password' => ['required', Password::defaults()]]);

            if ($check->fails()) {
                $this->error($check->errors()->first('password'));

                return self::FAILURE;
            }

            $user = User::create([
                'name' => $this->option('name') ?: strtok($email, '@'),
                'email' => $email,
                'password' => $password,
            ]);
            $this->info("Created {$email}.");
        }

        $user->addRole(RoleName::Superadmin->value);
        $this->info("{$email} can now sign in to /admin.");

        return self::SUCCESS;
    }
}
