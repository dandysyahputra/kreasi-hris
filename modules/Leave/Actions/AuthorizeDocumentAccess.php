<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Modules\Document\Contracts\DocumentStore;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Approval\ResolveApprovalContext;
use Modules\Leave\DTOs\AuthorizedDocumentData;
use Modules\Leave\Policies\LeaveRequestPolicy;

final class AuthorizeDocumentAccess
{
    public function __construct(
        private readonly DocumentStore $documents,
        private readonly LeaveRequestRepository $requests,
        private readonly ResolveApprovalContext $resolveContext,
        private readonly LeaveRequestPolicy $policy,
    ) {}

    public function handle(int $documentId, int $actorUserId, UserRole $actorRole): ?AuthorizedDocumentData
    {
        $document = $this->documents->find($documentId);

        if ($document === null) {
            return null;
        }

        $requestModel = $this->requests->findByDocumentId($documentId);

        if ($requestModel === null) {
            return null;
        }

        $request = $this->requests->toData($requestModel);
        $context = $this->resolveContext->handle($request, $actorUserId, $actorRole);

        if (! $this->policy->view($context) && ! $this->policy->decide($context)) {
            return null;
        }

        return new AuthorizedDocumentData(
            document: $document,
            leaveRequestId: (int) $requestModel->getKey(),
        );
    }
}
