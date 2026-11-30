<?php

declare(strict_types=1);

namespace Modules\Document\Contracts;

use Illuminate\Http\UploadedFile;
use Modules\Document\DTOs\DocumentReference;

interface DocumentStore
{
    public function store(UploadedFile $file, int $uploadedByUserId, string $directory): DocumentReference;

    public function find(int $id): ?DocumentReference;

    public function delete(DocumentReference $document): void;
}
