<?php

declare(strict_types=1);

namespace Modules\Ai\Contracts;

use Modules\Ai\DTOs\AiLeaveRequestPrefillData;

interface AiLeaveRequestPrefillContract
{
    public function prefill(string $message, string $today): AiLeaveRequestPrefillData;
}
