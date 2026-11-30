<?php

declare(strict_types=1);

namespace Tests\Unit\Leave;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Modules\Leave\Actions\CalculateLeaveDays;
use Modules\Leave\Enums\DayCountMode;
use PHPUnit\Framework\TestCase;

class CalculateLeaveDaysTest extends TestCase
{
    public function test_friday_to_monday_counts_three_working_days(): void
    {
        $days = (new CalculateLeaveDays)->handle(
            CarbonImmutable::parse('2026-12-04'),
            CarbonImmutable::parse('2026-12-07'),
            DayCountMode::WorkingDay,
        );

        $this->assertSame(3.0, $days);
    }

    public function test_holiday_is_excluded_from_working_days(): void
    {
        $days = (new CalculateLeaveDays)->handle(
            CarbonImmutable::parse('2026-12-04'),
            CarbonImmutable::parse('2026-12-07'),
            DayCountMode::WorkingDay,
            ['2026-12-07'],
        );

        $this->assertSame(2.0, $days);
    }

    public function test_calendar_day_mode_includes_weekend(): void
    {
        $days = (new CalculateLeaveDays)->handle(
            CarbonImmutable::parse('2026-12-04'),
            CarbonImmutable::parse('2026-12-07'),
            DayCountMode::CalendarDay,
            ['2026-12-07'],
        );

        $this->assertSame(4.0, $days);
    }

    public function test_reversed_range_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tanggal akhir harus sama atau setelah tanggal mulai.');

        (new CalculateLeaveDays)->handle(
            CarbonImmutable::parse('2026-12-08'),
            CarbonImmutable::parse('2026-12-07'),
            DayCountMode::WorkingDay,
        );
    }
}
