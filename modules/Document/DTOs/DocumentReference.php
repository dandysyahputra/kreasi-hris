<?php

declare(strict_types=1);

namespace Modules\Document\DTOs;

final readonly class DocumentReference
{
    public function __construct(
        public int $id,
        public string $disk,
        public string $path,
        public string $originalName,
        public string $mimeType,
        public int $size,
    ) {}
}
