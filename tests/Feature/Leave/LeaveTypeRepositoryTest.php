<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class LeaveTypeRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_types_returns_only_active_leave_types_ordered_by_name(): void
    {
        LeaveType::factory()->create(['name' => 'Zeta', 'is_active' => true]);
        LeaveType::factory()->create(['name' => 'Alpha', 'is_active' => true]);
        LeaveType::factory()->create(['name' => 'Hidden', 'is_active' => false]);

        $repository = $this->app->make(LeaveTypeContract::class);
        $types = $repository->activeTypes();

        $this->assertCount(2, $types);
        $this->assertSame('Alpha', $types[0]->name);
        $this->assertSame('Zeta', $types[1]->name);
    }

    public function test_policy_fields_are_exposed_on_the_leave_type_dto(): void
    {
        $leaveType = LeaveType::factory()->create([
            'is_active' => true,
            'min_tenure_months' => 3,
            'requires_arrival_time' => true,
            'latest_arrival_time' => '12:00',
        ]);

        $dto = $this->app->make(LeaveTypeContract::class)->findActiveById((int) $leaveType->getKey());

        $this->assertNotNull($dto);
        $this->assertSame(3, $dto->minTenureMonths);
        $this->assertTrue($dto->requiresArrivalTime);
        $this->assertSame('12:00', substr((string) $dto->latestArrivalTime, 0, 5));
    }
}
