<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\ApproveLeaveRequestData;
use Modules\Leave\DTOs\RejectLeaveRequestData;

final class ApprovalInbox extends Component
{
    public ?int $selectedRequestId = null;

    public string $actionType = ''; // 'approve' or 'reject'

    public string $reason = '';

    public ?string $formError = null;

    public ?string $successMessage = null;

    public function mount(EmployeeContract $employees): void
    {
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $employee = $employees->findByUserId((int) $userId);

        abort_unless($employee !== null && $employee->isActive, 403, 'Profil karyawan aktif tidak ditemukan.');
    }

    #[Computed]
    public function pendingRequests(): array
    {
        $userId = (int) Auth::id();
        $role = $this->actorRole();

        return app(LeaveRequestContract::class)->pendingDirectReports($userId, $role);
    }

    public function openAction(int $requestId, string $type): void
    {
        $this->selectedRequestId = $requestId;
        $this->actionType = $type;
        $this->reason = '';
        $this->formError = null;
    }

    public function closeAction(): void
    {
        $this->selectedRequestId = null;
        $this->actionType = '';
        $this->reason = '';
    }

    public function submitAction(): void
    {
        $this->formError = null;
        $userId = (int) Auth::id();
        $role = $this->actorRole();

        $requests = app(LeaveRequestContract::class);

        try {
            if ($this->actionType === 'approve') {
                $requests->approve(new ApproveLeaveRequestData(
                    requestId: (int) $this->selectedRequestId,
                    actorUserId: $userId,
                    actorRole: $role,
                    confirmationNote: null,
                ));
                $this->successMessage = 'Pengajuan #'.$this->selectedRequestId.' berhasil disetujui.';
            } elseif ($this->actionType === 'reject') {
                if (trim($this->reason) === '') {
                    $this->formError = 'Alasan penolakan wajib diisi.';

                    return;
                }

                $requests->reject(new RejectLeaveRequestData(
                    requestId: (int) $this->selectedRequestId,
                    actorUserId: $userId,
                    actorRole: $role,
                    reason: $this->reason,
                    confirmationNote: null,
                ));
                $this->successMessage = 'Pengajuan #'.$this->selectedRequestId.' berhasil ditolak.';
            }

            $this->closeAction();
        } catch (\Throwable $exception) {
            $this->formError = $exception->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.approval-inbox');
    }

    private function actorRole(): UserRole
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return UserRole::Employee;
        }

        $rawRole = $user->getAttribute('role');

        if ($rawRole instanceof UserRole) {
            return $rawRole;
        }

        return is_string($rawRole) ? UserRole::tryFrom($rawRole) ?? UserRole::Employee : UserRole::Employee;
    }
}
