<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Database\Seeders\LeaveEntitlementRuleSeeder;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(LeaveTypeSeeder::class);
        $this->call(LeaveEntitlementRuleSeeder::class);

        if (app()->environment(['local', 'testing'])) {
            User::query()->updateOrCreate(
                ['email' => 'superadmin@kreasi.test'],
                [
                    'name' => 'Super Admin',
                    'password' => Hash::make('password'),
                    'role' => UserRole::SuperAdmin,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
