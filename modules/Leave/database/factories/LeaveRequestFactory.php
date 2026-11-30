<?php

declare(strict_types=1);

namespace Modules\Leave\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    protected $model = LeaveRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => fake()->numberBetween(1, 100),
            'leave_type_id' => LeaveType::factory(),
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-01',
            'reason' => fake()->sentence(),
            'attachment_document_id' => null,
            'days' => 1,
            'status' => RequestStatus::Submitted,
            'submitted_at' => now(),
        ];
    }
}
