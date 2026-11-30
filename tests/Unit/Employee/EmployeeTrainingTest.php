<?php

declare(strict_types=1);

namespace Tests\Unit\Employee;

use Carbon\CarbonImmutable;
use Modules\Employee\Models\Employee;
use PHPUnit\Framework\TestCase;

class EmployeeTrainingTest extends TestCase
{
    public function test_employee_completes_training_after_three_months(): void
    {
        $employee = new Employee;
        $employee->setRawAttributes(['join_date' => '2026-09-01'], true);

        $this->assertFalse($employee->hasCompletedTraining(CarbonImmutable::parse('2026-11-30')));
        $this->assertTrue($employee->hasCompletedTraining(CarbonImmutable::parse('2026-12-01')));
        $this->assertTrue($employee->hasCompletedTraining(CarbonImmutable::parse('2026-12-02')));
    }
}
