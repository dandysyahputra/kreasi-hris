<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Modules\Identity\Enums\UserRole;

final class CreateSuperAdmin extends Command
{
    protected $signature = 'identity:create-super-admin {name} {email}';

    protected $description = 'Create a production super admin without a seeded password';

    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));
        $email = trim((string) $this->argument('email'));

        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Provide a valid name and email.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with that email already exists.');

            return self::FAILURE;
        }

        $password = $this->secret('Password');
        $confirmation = $this->secret('Confirm password');

        if (! is_string($password) || strlen($password) < 8 || $password !== $confirmation) {
            $this->error('Passwords must match and contain at least 8 characters.');

            return self::FAILURE;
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
