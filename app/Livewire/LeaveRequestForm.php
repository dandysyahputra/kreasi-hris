<?php

declare(strict_types=1);

namespace App\Livewire;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Modules\Document\Contracts\DocumentStore;
use Modules\Document\DTOs\DocumentReference;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\LeaveRequestPreviewData;
use Modules\Leave\DTOs\LeaveTypeData;
use Modules\Leave\DTOs\SubmitLeaveRequestData;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Throwable;
use UnexpectedValueException;

final class LeaveRequestForm extends Component
{
    use WithFileUploads;

    public ?int $employeeId = null;

    public string $employeeName = '';

    public ?int $leaveTypeId = null;

    public string $startDate = '';

    public string $endDate = '';

    public string $arrivalTime = '';

    public string $reason = '';

    public ?UploadedFile $attachment = null;

    public ?string $formError = null;

    public ?string $successMessage = null;

    public function mount(EmployeeContract $employees): void
    {
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $employee = $employees->findByUserId((int) $userId);

        abort_unless($employee !== null && $employee->isActive, 403, 'Profil karyawan aktif tidak ditemukan.');

        $this->employeeId = $employee->id;
        $this->employeeName = $employee->name;
    }

    public function save(LeaveRequestContract $requests, DocumentStore $documents): void
    {
        $this->formError = null;
        $this->successMessage = null;
        $this->resetErrorBag();

        $this->validate($this->rules());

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

            throw $exception;
        }

        $this->successMessage = 'Pengajuan #'.$request->id.' berhasil dikirim.';
        $this->reset('leaveTypeId', 'startDate', 'endDate', 'arrivalTime', 'reason', 'attachment');
        session()->flash('leave_request_success', $this->successMessage);
        $this->redirect(route('leave-requests.show', ['leaveRequest' => $request->id]));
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

        if ($this->employeeId === null || $this->leaveTypeId === null || ! $validDate) {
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

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $activeTypeIds = [];

        foreach ($this->leaveTypes() as $leaveType) {
            $activeTypeIds[] = $leaveType->id;
        }

        return [
            'leaveTypeId' => ['required', 'integer', Rule::in($activeTypeIds)],
            'startDate' => ['required', 'date_format:Y-m-d'],
            'endDate' => ['required', 'date_format:Y-m-d'],
            'arrivalTime' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    private function submitData(?int $attachmentDocumentId): SubmitLeaveRequestData
    {
        return new SubmitLeaveRequestData(
            employeeId: (int) $this->employeeId,
            leaveTypeId: (int) $this->leaveTypeId,
            startDate: CarbonImmutable::parse($this->startDate),
            endDate: CarbonImmutable::parse($this->endDate),
            reason: $this->reason,
            attachmentDocumentId: $attachmentDocumentId,
            actorUserId: (int) Auth::id(),
            arrivalTime: $this->arrivalTime === '' ? null : $this->arrivalTime,
        );
    }

    private function applyPreviewErrors(LeaveRequestPreviewData $preview): void
    {
        foreach ($preview->errors as $field => $message) {
            if ($field === 'formError') {
                $this->formError = $message;

                continue;
            }

            $this->addError($field, $message);
        }
    }
}
