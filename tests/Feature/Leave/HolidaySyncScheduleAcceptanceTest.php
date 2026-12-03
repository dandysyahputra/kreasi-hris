<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class HolidaySyncScheduleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_r10_holiday_sync_is_manual_only_and_not_scheduled(): void
    {
        $this->assertArrayHasKey('leave:sync-holidays', Artisan::all());

        $this->assertSame(0, Artisan::call('schedule:list'));

        $schedule = Artisan::output();

        $this->assertStringContainsString('leave:grant-annual-entitlements', $schedule);
        $this->assertStringContainsString('leave:send-backup-reminders', $schedule);
        $this->assertStringContainsString('queue:work --stop-when-empty', $schedule);
        $this->assertStringNotContainsString('leave:sync-holidays', $schedule);
    }
}
