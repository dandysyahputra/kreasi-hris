<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use Modules\Identity\Enums\UserRole;
use PHPUnit\Framework\TestCase;

final class UserRoleTest extends TestCase
{
    public function test_user_roles_expose_labels_and_admin_state(): void
    {
        self::assertSame('Super Admin', UserRole::SuperAdmin->label());
        self::assertSame('Admin', UserRole::Admin->label());
        self::assertSame('Karyawan', UserRole::Employee->label());
        self::assertTrue(UserRole::SuperAdmin->isAdmin());
        self::assertTrue(UserRole::Admin->isAdmin());
        self::assertFalse(UserRole::Employee->isAdmin());
    }
}
