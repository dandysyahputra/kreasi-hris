<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Document\Contracts\DocumentStore;
use Modules\Employee\Contracts\EmployeeContract;

final class DeleteLeaveRequestDraft
{
    public function __construct(
        private readonly LeaveRequestRepository $requests,
        private readonly DocumentStore $documents,
        private readonly EmployeeContract $employees,
    ) {}

    public function handle(int $draftId, int $actorUserId): void
    {
        DB::transaction(function () use ($draftId, $actorUserId): void {
            $draft = $this->requests->findForUpdate($draftId);

            if ($draft === null) {
                throw new InvalidArgumentException('Draft tidak ditemukan.');
            }

            $request = $this->requests->toData($draft);
            $employee = $this->employees->findByUserId($actorUserId);

            if ($employee === null || $employee->id !== $request->employeeId || $request->status->value !== 'draft') {
                throw new InvalidArgumentException('Draft tidak dapat dihapus.');
            }

            if ($request->attachmentDocumentId !== null) {
                $document = $this->documents->find($request->attachmentDocumentId);

                if ($document !== null) {
                    $this->documents->delete($document);
                }
            }

            $draft->delete();
        });
    }
}
