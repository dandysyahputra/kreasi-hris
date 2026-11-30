<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestDecisionData;

final class LeaveRequestDetail extends Component
{
    public string $requestId = '';

    public ?string $formError = null;

    public ?string $successMessage = null;

    public ?LeaveRequestData $request = null;

    /** @var list<LeaveRequestDecisionData> */
    public array $decisions = [];

    public function mount(string $leaveRequest): void
    {
        $this->requestId = $leaveRequest;

        $requests = app(LeaveRequestContract::class);

        $this->request = $requests->findForActor(
            (int) $leaveRequest,
            (int) Auth::id(),
            $this->actorRole(),
        );

        abort_unless($this->request !== null, 403, 'Pengajuan tidak ditemukan atau tidak dapat diakses.');

        $this->decisions = $requests->decisionsFor((int) $leaveRequest);
    }

    public function render()
    {
        return view('livewire.leave-request-detail');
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
