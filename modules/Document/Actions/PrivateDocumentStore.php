<?php

declare(strict_types=1);

namespace Modules\Document\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Document\Contracts\DocumentStore;
use Modules\Document\DTOs\DocumentReference;
use Modules\Document\Models\Document;
use RuntimeException;

final class PrivateDocumentStore implements DocumentStore
{
    public function store(UploadedFile $file, int $uploadedByUserId, string $directory): DocumentReference
    {
        if (! $file->isValid()) {
            throw new RuntimeException('Uploaded file is not valid.');
        }

        $path = $file->store($directory, 'private');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Unable to store uploaded file.');
        }

        $document = Document::query()->create([
            'uploaded_by_user_id' => $uploadedByUserId,
            'disk' => 'private',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ]);

        return new DocumentReference(
            id: (int) $document->getKey(),
            disk: 'private',
            path: $path,
            originalName: (string) $document->getAttribute('original_name'),
            mimeType: (string) $document->getAttribute('mime_type'),
            size: (int) $document->getAttribute('size'),
        );
    }

    public function find(int $id): ?DocumentReference
    {
        $document = Document::query()->find($id);

        if ($document === null) {
            return null;
        }

        return new DocumentReference(
            id: (int) $document->getKey(),
            disk: (string) $document->getAttribute('disk'),
            path: (string) $document->getAttribute('path'),
            originalName: (string) $document->getAttribute('original_name'),
            mimeType: (string) $document->getAttribute('mime_type'),
            size: (int) $document->getAttribute('size'),
        );
    }

    public function delete(DocumentReference $document): void
    {
        Storage::disk($document->disk)->delete($document->path);

        Document::query()->whereKey($document->id)->delete();
    }
}
