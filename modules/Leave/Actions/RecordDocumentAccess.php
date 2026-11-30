<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Modules\Identity\Enums\UserRole;

final class RecordDocumentAccess
{
    public function __construct(
        private readonly AuthorizeDocumentAccess $authorize,
        private readonly RecordAuditLog $auditLog,
    ) {}

    public function handle(int $documentId, int $actorUserId, UserRole $actorRole): void
    {
        $authorized = $this->authorize->handle($documentId, $actorUserId, $actorRole);

        if ($authorized === null) {
            return;
        }

        $this->auditLog->handle(
            action: 'leave_request.document_accessed',
            after: [
                'document_id' => $authorized->document->id,
                'leave_request_id' => $authorized->leaveRequestId,
            ],
            actorUserId: $actorUserId,
        );
    }
}
