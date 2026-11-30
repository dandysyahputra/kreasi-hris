<?php

declare(strict_types=1);

namespace Modules\Leave\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Leave\Enums\HolidaySource;
use Modules\Leave\Enums\HolidayType;
use Modules\Leave\Models\Holiday;

/**
 * @extends Factory<Holiday>
 */
class HolidayFactory extends Factory
{
    protected $model = Holiday::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'external_id' => 'hol_'.fake()->unique()->numerify('####'),
            'date' => fake()->unique()->dateTimeBetween('2026-01-01', '2026-12-31'),
            'name' => fake()->sentence(3),
            'type' => HolidayType::National,
            'description' => null,
            'source' => HolidaySource::Manual,
            'year' => 2026,
            'is_joint_leave' => false,
            'is_active' => true,
        ];
    }

    public function jointLeave(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => HolidayType::JointLeave,
            'is_joint_leave' => true,
        ]);
    }

    public function api(): static
    {
        return $this->state(fn (array $attributes): array => [
            'source' => HolidaySource::Api,
        ]);
    }
}
