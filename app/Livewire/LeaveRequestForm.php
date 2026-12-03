<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Modules\Document\Contracts\DocumentStore;
use Modules\Document\DTOs\DocumentReference;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Employee\DTOs\EmployeeData;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\LeaveRequestPreviewData;
use Modules\Leave\DTOs\LeaveTypeData;
use Modules\Leave\DTOs\SubmitLeaveRequestData;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\RequestStatus;
use Throwable;
use UnexpectedValueException;

final class LeaveRequestForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $employeeId = null;

    public ?int $draftId = null;

    #[Locked]
    public string $employeeName = '';

    public ?int $leaveTypeId = null;

    public string $startDate = '';

    public string $endDate = '';

    public string $arrivalTime = '';

    public string $reason = '';

    public ?string $backupSelection = null;

    public string $handoverNote = '';

    public ?UploadedFile $attachment = null;

    public ?string $formError = null;

    public ?string $successMessage = null;

    public function mount(EmployeeContract $employees, ?int $draft = null): void
    {
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $employee = $employees->findByUserId((int) $userId);

        abort_unless($employee !== null && $employee->isActive, 403, 'Profil karyawan aktif tidak ditemukan.');

        $this->employeeId = $employee->id;
        $this->employeeName = $employee->name;

        $aiPrefill = session()->pull('ai_prefill');

        if (is_array($aiPrefill)) {
            if (isset($aiPrefill['leaveTypeId']) && is_numeric($aiPrefill['leaveTypeId'])) {
                $this->leaveTypeId = (int) $aiPrefill['leaveTypeId'];
            }

            if (isset($aiPrefill['startDate']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $aiPrefill['startDate'])) {
                $this->startDate = (string) $aiPrefill['startDate'];
            }

            if (isset($aiPrefill['endDate']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $aiPrefill['endDate'])) {
                $this->endDate = (string) $aiPrefill['endDate'];
            }

            if (isset($aiPrefill['arrivalTime']) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $aiPrefill['arrivalTime'])) {
                $this->arrivalTime = (string) $aiPrefill['arrivalTime'];
            }

            $this->successMessage = 'Saran dari teks telah diisi. Periksa data sebelum mengajukan.';
        }

        if ($draft !== null) {
            $draftRequest = app(LeaveRequestContract::class)->findForActor(
                $draft,
                $userId,
                $this->actorRole(),
            );

            if ($draftRequest === null || $draftRequest->status !== RequestStatus::Draft) {
                abort(404);
            }

            $this->draftId = $draftRequest->id;
            $this->leaveTypeId = $draftRequest->leaveTypeId;
            $this->startDate = $draftRequest->startDate->toDateString();
            $this->endDate = $draftRequest->endDate->toDateString();
            $this->reason = $draftRequest->reason;
            $this->backupSelection = $draftRequest->backupIsApprover
                ? 'approver'
                : ($draftRequest->backupEmployeeId !== null ? (string) $draftRequest->backupEmployeeId : null);
            $this->handoverNote = $draftRequest->handoverNote ?? '';
        }
    }

    public function save(LeaveRequestContract $requests, DocumentStore $documents): void
    {
        $this->formError = null;
        $this->successMessage = null;
        $this->resetErrorBag();

        $this->validate($this->rules(), $this->messages());

        $leaveType = $this->selectedType();

        if ($leaveType === null) {
            $this->addError('leaveTypeId', 'Pilih jenis pengajuan yang aktif.');

            return;
        }

        $data = $this->submitData($this->attachment instanceof UploadedFile ? 0 : null);

        try {
            $preview = $requests->preview($data);
        } catch (UnexpectedValueException $exception) {
            $this->formError = $exception->getMessage();

            return;
        }

        if (! $preview->valid) {
            $this->applyPreviewErrors($preview);

            return;
        }

        $document = null;

        try {
            if ($this->attachment instanceof UploadedFile) {
                $document = $documents->store(
                    $this->attachment,
                    (int) Auth::id(),
                    'leave-attachments',
                );

                $data = $this->submitData($document->id);
            }

            $request = $requests->submit($data);
        } catch (InvalidArgumentException|UnexpectedValueException $exception) {
            $this->discardDocument($document, $documents);
            $this->formError = $exception->getMessage();

            return;
        } catch (Throwable $exception) {
            $this->discardDocument($document, $documents);
            report($exception);
            $this->formError = 'Pengajuan gagal dikirim karena gangguan sistem. Coba lagi.';

            return;
        }

        $this->successMessage = 'Pengajuan #'.$request->id.' berhasil dikirim.';
        $this->reset('leaveTypeId', 'startDate', 'endDate', 'arrivalTime', 'reason', 'attachment', 'backupSelection', 'handoverNote');
        session()->flash('leave_request_success', $this->successMessage);
        $this->redirect(route('leave-requests.show', ['leaveRequest' => $request->id]));
    }

    public function saveDraft(LeaveRequestContract $requests, DocumentStore $documents): void
    {
        $this->formError = null;
        $this->successMessage = null;
        $this->resetErrorBag();

        $this->validate([
            'leaveTypeId' => ['nullable', 'integer'],
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d'],
            'arrivalTime' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        if ($this->leaveTypeId === null || $this->startDate === '' || $this->endDate === '') {
            $this->formError = 'Jenis, tanggal mulai, dan tanggal selesai wajib diisi sebelum menyimpan draft.';

            return;
        }

        $document = null;
        $oldDocumentId = null;

        try {
            if ($this->attachment instanceof UploadedFile) {
                $document = $documents->store(
                    $this->attachment,
                    (int) Auth::id(),
                    'leave-attachments',
                );
            } elseif ($this->draftId !== null) {
                $existing = $requests->findForActor(
                    $this->draftId,
                    (int) Auth::id(),
                    $this->actorRole(),
                );
                $oldDocumentId = $existing?->attachmentDocumentId;
            }

            $request = $requests->saveDraft(
                $this->submitData($document?->id ?? $oldDocumentId),
                $this->draftId,
            );

            $this->draftId = $request->id;

            if ($document !== null && $oldDocumentId !== null && $oldDocumentId !== $document->id) {
                $oldDocument = $documents->find($oldDocumentId);

                if ($oldDocument !== null) {
                    $documents->delete($oldDocument);
                }
            }

            $this->successMessage = 'Draft pengajuan berhasil disimpan.';
        } catch (InvalidArgumentException|UnexpectedValueException $exception) {
            if ($document !== null) {
                $this->discardDocument($document, $documents);
            }

            $this->formError = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($document !== null) {
                $this->discardDocument($document, $documents);
            }

            report($exception);
            $this->formError = 'Draft gagal disimpan karena gangguan sistem. Coba lagi.';
        }
    }

    public function submitDraft(LeaveRequestContract $requests): void
    {
        $this->formError = null;
        $this->successMessage = null;

        if ($this->draftId === null) {
            $this->formError = 'Simpan draft terlebih dahulu.';

            return;
        }

        try {
            $request = $requests->submitDraft($this->draftId, (int) Auth::id());
            $this->draftId = null;
            $this->successMessage = 'Pengajuan #'.$request->id.' berhasil dikirim.';
            session()->flash('leave_request_success', $this->successMessage);
            $this->redirect(route('leave-requests.show', ['leaveRequest' => $request->id]));
        } catch (InvalidArgumentException|UnexpectedValueException $exception) {
            $this->formError = $exception->getMessage();
        } catch (Throwable $exception) {
            report($exception);
            $this->formError = 'Pengajuan dari draft gagal dikirim karena gangguan sistem. Coba lagi.';
        }
    }

    public function deleteDraft(LeaveRequestContract $requests): void
    {
        $this->formError = null;

        if ($this->draftId === null) {
            return;
        }

        try {
            $requests->deleteDraft($this->draftId, (int) Auth::id());
            $this->draftId = null;
            $this->successMessage = 'Draft berhasil dihapus.';
            $this->reset('leaveTypeId', 'startDate', 'endDate', 'arrivalTime', 'reason', 'attachment', 'backupSelection', 'handoverNote');
        } catch (InvalidArgumentException|UnexpectedValueException $exception) {
            $this->formError = $exception->getMessage();
        } catch (Throwable $exception) {
            report($exception);
            $this->formError = 'Draft gagal dihapus karena gangguan sistem. Coba lagi.';
        }
    }

    private function discardDocument(?DocumentReference $document, DocumentStore $documents): void
    {
        if ($document === null) {
            return;
        }

        try {
            $documents->delete($document);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    #[Computed]
    public function leaveTypes(): array
    {
        return app(LeaveTypeContract::class)->activeTypes();
    }

    #[Computed]
    public function selectedType(): ?LeaveTypeData
    {
        if ($this->leaveTypeId === null) {
            return null;
        }

        foreach ($this->leaveTypes() as $leaveType) {
            if ($leaveType->id === $this->leaveTypeId) {
                return $leaveType;
            }
        }

        return null;
    }

    /**
     * @return list<EmployeeData>
     */
    #[Computed]
    public function eligibleBackups(): array
    {
        if ($this->selectedType()?->requiresBackup !== true) {
            return [];
        }

        return app(EmployeeContract::class)->eligibleBackupsFor($this->authenticatedEmployee()->id);
    }

    #[Computed]
    public function selectedUnitLabel(): string
    {
        $leaveType = $this->selectedType();
        $unit = $leaveType === null
            ? null
            : LeaveUnit::tryFrom($leaveType->unit);

        return $unit?->getLabel() ?? 'Hari';
    }

    #[Computed]
    public function selectedDayCountLabel(): string
    {
        $leaveType = $this->selectedType();
        $mode = $leaveType === null
            ? null
            : DayCountMode::tryFrom($leaveType->dayCountMode);

        return $mode?->getLabel() ?? 'Hari Kerja';
    }

    #[Computed]
    public function selectedAttachmentLabel(): string
    {
        $leaveType = $this->selectedType();
        $requirement = $leaveType === null
            ? null
            : AttachmentRequirement::tryFrom($leaveType->attachmentRequirement);

        return $requirement?->getLabel() ?? 'Tidak';
    }

    #[Computed]
    public function preview(): LeaveRequestPreviewData
    {
        $validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->startDate) === 1
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->endDate) === 1;

        if ($this->leaveTypeId === null || ! $validDate) {
            return new LeaveRequestPreviewData(false, 0.0, null, null, null, null);
        }

        try {
            return app(LeaveRequestContract::class)->preview(
                $this->submitData($this->attachment instanceof UploadedFile ? 0 : null),
            );
        } catch (UnexpectedValueException $exception) {
            return new LeaveRequestPreviewData(
                valid: false,
                days: 0.0,
                balanceBefore: null,
                balanceAfter: null,
                quotaUsed: null,
                quotaRemaining: null,
                errors: ['formError' => $exception->getMessage()],
            );
        }
    }

    public function render()
    {
        return view('livewire.leave-request-form');
    }

    public function updatedLeaveTypeId(): void
    {
        unset($this->selectedType, $this->eligibleBackups);

        if ($this->selectedType()?->requiresBackup !== true) {
            $this->reset('backupSelection', 'handoverNote');
        }

        $this->resetErrorBag();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $activeTypeIds = [];

        foreach ($this->leaveTypes() as $leaveType) {
            $activeTypeIds[] = $leaveType->id;
        }

        $rules = [
            'leaveTypeId' => ['required', 'integer', Rule::in($activeTypeIds)],
            'startDate' => ['required', 'date_format:Y-m-d'],
            'endDate' => ['required', 'date_format:Y-m-d'],
            'arrivalTime' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];

        if ($this->selectedType()?->requiresBackup === true) {
            $backupOptions = $this->eligibleBackups() === []
                ? ['approver']
                : array_map(static fn (EmployeeData $employee): string => (string) $employee->id, $this->eligibleBackups());

            $rules['backupSelection'] = ['required', 'string', Rule::in($backupOptions)];
            $rules['handoverNote'] = ['nullable', 'string', 'max:500'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'backupSelection.required' => 'Pilih pengganti atau pilih Dikover atasan langsung.',
            'backupSelection.in' => 'Pilihan pengganti tidak tersedia. Silakan pilih ulang.',
            'handoverNote.max' => 'Catatan serah terima maksimal 500 karakter.',
        ];
    }

    private function submitData(?int $attachmentDocumentId): SubmitLeaveRequestData
    {
        $requiresBackup = $this->selectedType()?->requiresBackup === true;
        $backupIsApprover = $requiresBackup && $this->backupSelection === 'approver';
        $backupEmployeeId = $requiresBackup && $this->backupSelection !== null && ctype_digit($this->backupSelection)
            ? (int) $this->backupSelection
            : null;

        return new SubmitLeaveRequestData(
            employeeId: $this->authenticatedEmployee()->id,
            leaveTypeId: (int) $this->leaveTypeId,
            startDate: CarbonImmutable::parse($this->startDate),
            endDate: CarbonImmutable::parse($this->endDate),
            reason: $this->reason,
            attachmentDocumentId: $attachmentDocumentId,
            actorUserId: (int) Auth::id(),
            arrivalTime: $this->arrivalTime === '' ? null : $this->arrivalTime,
            backupEmployeeId: $backupEmployeeId,
            backupIsApprover: $backupIsApprover,
            handoverNote: $requiresBackup && trim($this->handoverNote) !== '' ? trim($this->handoverNote) : null,
        );
    }

    private function authenticatedEmployee(): EmployeeData
    {
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $employee = app(EmployeeContract::class)->findByUserId((int) $userId);

        abort_unless($employee !== null && $employee->isActive, 403, 'Profil karyawan aktif tidak ditemukan.');

        return $employee;
    }

    private function applyPreviewErrors(LeaveRequestPreviewData $preview): void
    {
        foreach ($preview->errors as $field => $message) {
            if ($field === 'formError') {
                $this->formError = $message;

                continue;
            }

            $errorField = in_array($field, ['backupEmployeeId', 'backupIsApprover'], true)
                ? 'backupSelection'
                : $field;
            $this->addError($errorField, $message);
        }
    }

    private function actorRole(): UserRole
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return UserRole::Employee;
        }

        $role = $user->getAttribute('role');

        if ($role instanceof UserRole) {
            return $role;
        }

        return is_string($role)
            ? UserRole::tryFrom($role) ?? UserRole::Employee
            : UserRole::Employee;
    }
}
