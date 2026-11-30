<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Modules\Employee\Models\Employee;
use Modules\Leave\Actions\GrantAnnualEntitlement;
use Modules\Leave\Actions\PostLeaveBalanceEntry;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Database\Seeders\LeaveEntitlementRuleSeeder;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;
use Modules\Leave\DTOs\LeaveBalanceEntryData;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class LeaveBalanceLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_balance_is_sum_of_ledger_entries_without_in_place_update(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);

        $employee = Employee::factory()->create(['join_date' => '2025-11-01']);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();
        $employeeId = (int) $employee->getKey();
        $leaveTypeId = (int) $leaveType->getKey();

        $this->app->make(GrantAnnualEntitlement::class)->handle(
            $employeeId,
            CarbonImmutable::parse('2025-11-01'),
            $leaveType,
            CarbonImmutable::parse('2026-11-01'),
        );

        $post = $this->app->make(PostLeaveBalanceEntry::class);
        $post->handle(new LeaveBalanceEntryData(
            employeeId: $employeeId,
            leaveTypeId: $leaveTypeId,
            entryType: LeaveBalanceEntryType::Usage,
            amountDays: -4.0,
            effectiveDate: CarbonImmutable::parse('2026-11-10'),
            referenceType: 'leave_request',
            referenceId: 'request-1',
        ));
        $post->handle(new LeaveBalanceEntryData(
            employeeId: $employeeId,
            leaveTypeId: $leaveTypeId,
            entryType: LeaveBalanceEntryType::Reversal,
            amountDays: 4.0,
            effectiveDate: CarbonImmutable::parse('2026-11-12'),
            referenceType: 'leave_request',
            referenceId: 'request-1-reversal',
        ));

        $balance = $this->app->make(LeaveBalanceContract::class);

        $this->assertSame(12.0, $balance->balanceFor($employeeId, $leaveTypeId));
        $this->assertSame(8.0, $balance->balanceFor($employeeId, $leaveTypeId, CarbonImmutable::parse('2026-11-11')));
        $this->assertSame(12.0, $balance->balanceFor($employeeId, $leaveTypeId, CarbonImmutable::parse('2026-11-09')));
    }

    public function test_adjustment_requires_actor_and_reason(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->app->make(PostLeaveBalanceEntry::class)->handle(new LeaveBalanceEntryData(
            employeeId: 1,
            leaveTypeId: 1,
            entryType: LeaveBalanceEntryType::Adjustment,
            amountDays: 1.0,
            effectiveDate: CarbonImmutable::parse('2026-11-30'),
            referenceType: 'manual',
            referenceId: 'adjustment-1',
        ));
    }
}
