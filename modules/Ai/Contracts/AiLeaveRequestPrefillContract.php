<?php

declare(strict_types=1);

namespace Modules\Ai\Contracts;

use Modules\Ai\DTOs\AiLeaveRequestPrefillData;

interface AiLeaveRequestPrefillContract
{
    /**
     * @param  list<array{code: string, name: string}>  $availableLeaveTypes
     */
    public function prefill(string $message, string $today, array $availableLeaveTypes = []): AiLeaveRequestPrefillData;
}
