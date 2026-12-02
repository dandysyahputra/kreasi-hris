<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Modules\Identity\Enums\UserRole;

final class CreateSuperAdmin extends Command
{
    protected $signature = 'app:create-super-admin {name?} {email?}';

    protected $description = 'Create a production super admin without a seeded password';

    public function handle(): int
    {
        if (! $name = trim((string) $this->argument('name'))) {
            $name = $this->ask('Name');
        }

        if (! $email = trim((string) $this->argument('email'))) {
            $email = $this->ask('Email');
        }

        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Provide a valid name and email.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with that email already exists.');

            return self::FAILURE;
        }

        // Weak password policy: at least 12 chars, 1 uppercase, 1 lowercase, 1 digit, 1 symbol
        $password = null;
        while (true) {
            $password = $this->secret('Password');
            $confirmation = $this->secret('Confirm password');

            if (! is_string($password) || ! is_string($confirmation)) {
                $this->error('Passwords must match and contain at least 12 characters with uppercase, lowercase, digit, and symbol.');

                continue;
            }

            $minLength = 12;
            $hasUpper = preg_match('/[A-Z]/', $password);
            $hasLower = preg_match('/[a-z]/', $password);
            $hasDigit = preg_match('/\d/', $password);
            $hasSymbol = preg_match('/[\p{P}\p{S}]/u', $password) === 1;

            if (strlen($password) < $minLength || ! $hasUpper || ! $hasLower || ! $hasDigit || ! $hasSymbol || $password !== $confirmation) {
                $this->error('Passwords must match and contain at least 12 characters with uppercase, lowercase, digit, and symbol.');

                continue;
            }

            break;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::SuperAdmin,
            'email_verified_at' => now(),
        ]);

        $this->info(sprintf('Created super admin %s.', $email));

        return self::SUCCESS;
    }
}
