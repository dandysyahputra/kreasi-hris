<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Modules\Document\DTOs\DocumentReference;

final readonly class AuthorizedDocumentData
{
    public function __construct(
        public DocumentReference $document,
        public int $leaveRequestId,
    ) {}
}
