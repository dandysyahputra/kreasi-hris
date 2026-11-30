<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Carbon\CarbonImmutable;
use Modules\Leave\Enums\HolidaySource;
use Modules\Leave\Enums\HolidayType;
use Modules\Leave\Models\Holiday;

final readonly class HolidayData
{
    public function __construct(
        public ?int $id,
        public ?string $externalId,
        public CarbonImmutable $date,
        public string $name,
        public HolidayType $type,
        public ?string $description,
        public HolidaySource $source,
        public int $year,
        public bool $isJointLeave,
        public bool $isActive,
    ) {}

    public static function fromModel(Holiday $holiday): self
    {
        $date = $holiday->getAttribute('date');
        $type = $holiday->getAttribute('type');
        $source = $holiday->getAttribute('source');

        return new self(
            id: (int) $holiday->getKey(),
            externalId: $holiday->getAttribute('external_id') === null
                ? null
                : (string) $holiday->getAttribute('external_id'),
            date: $date instanceof CarbonImmutable ? $date : CarbonImmutable::parse((string) $date),
            name: (string) $holiday->getAttribute('name'),
            type: $type instanceof HolidayType ? $type : HolidayType::from((string) $type),
            description: $holiday->getAttribute('description') === null
                ? null
                : (string) $holiday->getAttribute('description'),
            source: $source instanceof HolidaySource ? $source : HolidaySource::from((string) $source),
            year: (int) $holiday->getAttribute('year'),
            isJointLeave: (bool) $holiday->getAttribute('is_joint_leave'),
            isActive: (bool) $holiday->getAttribute('is_active'),
        );
    }
}
