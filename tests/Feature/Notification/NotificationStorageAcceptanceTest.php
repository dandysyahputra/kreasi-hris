<?php

declare(strict_types=1);

namespace Tests\Feature\Notification;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class NotificationStorageAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_r9_notifications_use_only_the_built_in_notifications_table(): void
    {
        $this->assertTrue(Schema::hasTable('notifications'));
        $this->assertFalse(Schema::hasTable('notification_preferences'));
        $this->assertFalse(Schema::hasTable('notification_delivery_logs'));
        $this->assertFalse(Schema::hasTable('notification_logs'));
    }
}
