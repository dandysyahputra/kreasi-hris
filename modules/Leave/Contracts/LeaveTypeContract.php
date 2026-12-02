<?php

declare(strict_types=1);

namespace Modules\Leave\Contracts;

use Modules\Leave\DTOs\LeaveTypeData;

interface LeaveTypeContract
{
    public function findByCode(string $code): ?LeaveTypeData;

    public function findById(int $id): ?LeaveTypeData;

    public function findActiveById(int $id): ?LeaveTypeData;

    /**
     * @return list<LeaveTypeData>
     */
    public function activeTypes(): array;
}
