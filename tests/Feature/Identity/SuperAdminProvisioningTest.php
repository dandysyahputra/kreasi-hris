<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Identity\Enums\UserRole;
use Tests\TestCase;

final class SuperAdminProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seed_skips_demo_super_admin(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseMissing('users', ['email' => 'superadmin@kreasi.test']);
    }

    public function test_local_seed_creates_demo_super_admin(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->seed();

        $this->assertDatabaseHas('users', ['email' => 'superadmin@kreasi.test']);
    }

    public function test_artisan_command_creates_super_admin(): void
    {
        $this->artisan('app:create-super-admin', [
            'name' => 'Owner',
            'email' => 'owner@kreasi.test',
        ])
            ->expectsQuestion('Password', 'Strong!P@ssw0rd12')
            ->expectsQuestion('Confirm password', 'Strong!P@ssw0rd12')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'owner@kreasi.test',
            'role' => UserRole::SuperAdmin->value,
        ]);
    }

    public function test_artisan_command_rejects_existing_email(): void
    {
        $this->seed();

        $this->artisan('app:create-super-admin', [
            'name' => 'Owner',
            'email' => 'superadmin@kreasi.test',
        ])->assertExitCode(1);
    }
}
