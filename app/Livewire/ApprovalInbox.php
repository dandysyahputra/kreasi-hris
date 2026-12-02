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
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\RejectLeaveRequestData;

final class ApprovalInbox extends Component
{
    public ?int $selectedRequestId = null;

    public string $actionType = ''; // 'approve', 'reject', or 'cancel'

    public string $reason = '';

    public ?string $confirmationNote = null;

    public ?string $formError = null;

    public ?string $successMessage = null;

    public function mount(EmployeeContract $employees): void
    {
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $rawRole = $user->getAttribute('role');
        $role = $rawRole instanceof UserRole ? $rawRole : (is_string($rawRole) ? UserRole::tryFrom($rawRole) : null);

        if (! $role?->isAdmin()) {
            $employee = $employees->findByUserId((int) $userId);

            abort_unless($employee !== null && $employee->isActive, 403, 'Profil karyawan aktif tidak ditemukan.');
        }
    }

    #[Computed]
    public function pendingRequests(): array
    {
        $userId = (int) Auth::id();
        $role = $this->actorRole();

        return app(LeaveRequestContract::class)->pendingForApprover($userId, $role);
    }

    public function openAction(int $requestId, string $type): void
    {
        $this->selectedRequestId = $requestId;
        $this->actionType = $type;
        $this->reason = '';
        $this->confirmationNote = null;
        $this->formError = null;
    }

    public function closeAction(): void
    {
        $this->selectedRequestId = null;
        $this->actionType = '';
        $this->reason = '';
        $this->confirmationNote = null;
    }

    public function submitAction(): void
    {
        $this->formError = null;
        $userId = (int) Auth::id();
        $role = $this->actorRole();

        $requests = app(LeaveRequestContract::class);

        $eligibility = $requests->decisionEligibility(
            (int) $this->selectedRequestId,
            $userId,
            $role,
        );

        if (! $eligibility->canDecide && $this->actionType !== 'cancel') {
            $this->formError = 'Anda tidak dapat menyetujui atau menolak pengajuan ini.';

            return;
        }

        if (! $eligibility->canCancel && $this->actionType === 'cancel') {
            $this->formError = 'Pengajuan ini tidak dapat dibatalkan.';

            return;
        }

        try {
            if ($this->actionType === 'approve') {
                if ($eligibility->requiresOnBehalfNote && trim($this->confirmationNote ?? '') === '') {
                    $this->formError = 'Catatan konfirmasi atasan wajib diisi.';

                    return;
                }

                $requests->approve(new ApproveLeaveRequestData(
                    requestId: (int) $this->selectedRequestId,
                    actorUserId: $userId,
                    actorRole: $role,
                    confirmationNote: trim($this->confirmationNote ?? ''),
                ));
                $this->successMessage = 'Pengajuan #'.$this->selectedRequestId.' berhasil disetujui.';
            } elseif ($this->actionType === 'reject') {
                if (trim($this->reason) === '') {
                    $this->formError = 'Alasan penolakan wajib diisi.';

                    return;
                }

                if ($eligibility->requiresOnBehalfNote && trim($this->confirmationNote ?? '') === '') {
                    $this->formError = 'Catatan konfirmasi atasan wajib diisi.';

                    return;
                }

                $requests->reject(new RejectLeaveRequestData(
                    requestId: (int) $this->selectedRequestId,
                    actorUserId: $userId,
                    actorRole: $role,
                    reason: trim($this->reason),
                    confirmationNote: trim($this->confirmationNote ?? ''),
                ));
                $this->successMessage = 'Pengajuan #'.$this->selectedRequestId.' berhasil ditolak.';
            } elseif ($this->actionType === 'cancel') {
                if (trim($this->reason) === '') {
                    $this->formError = 'Alasan pembatalan wajib diisi.';

                    return;
                }

                if ($eligibility->requiresOnBehalfNote && trim($this->confirmationNote ?? '') === '') {
                    $this->formError = 'Catatan konfirmasi atasan wajib diisi.';

                    return;
                }

                $requests->cancel(new CancelLeaveRequestData(
                    requestId: (int) $this->selectedRequestId,
                    actorUserId: $userId,
                    actorRole: $role,
                    reason: trim($this->reason),
                    confirmationNote: trim($this->confirmationNote ?? ''),
                ));
                $this->successMessage = 'Pengajuan #'.$this->selectedRequestId.' berhasil dibatalkan.';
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
