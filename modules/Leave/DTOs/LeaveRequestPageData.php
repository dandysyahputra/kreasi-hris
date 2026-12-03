<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class LeaveRequestPageData
{
    /**
     * @param  list<LeaveRequestData>  $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $currentPage,
        public int $perPage,
        public int $lastPage,
    ) {}
}
