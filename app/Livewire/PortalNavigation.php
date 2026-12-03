<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;

final class PortalNavigation extends Component
{
    public bool $showApprovals = false;

    public bool $showAdminPanel = false;

    public ?string $userName = null;

    public ?string $roleLabel = null;

    public function mount(EmployeeContract $employees): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $role = $this->role($user);
        $this->userName = $user->name;
        $this->roleLabel = $role?->label();
        $this->showAdminPanel = $role?->isAdmin() ?? false;

        if ($this->showAdminPanel) {
            $this->showApprovals = true;

            return;
        }

        $employee = $employees->findByUserId($user->id);

        if ($employee === null) {
            return;
        }

        $this->showApprovals = $employees->hasDirectReports($employee->id);
    }

    /**
     * @return list<array{key: string, label: string, href: string, icon: string, active: bool, showInMobile: bool}>
     */
    #[Computed]
    public function items(): array
    {
        $items = [
            $this->item('beranda', 'Beranda', route('portal.dashboard'), request()->routeIs('portal.dashboard')),
            $this->item('ajukan', 'Ajukan', route('leave-requests.create'), request()->routeIs('leave-requests.create', 'leave-requests.form')),
            $this->item('riwayat', 'Riwayat', route('leave-requests.index'), request()->routeIs('leave-requests.index', 'leave-requests.show')),
        ];

        if ($this->showApprovals) {
            $items[] = $this->item('persetujuan', 'Persetujuan', route('approvals.inbox'), request()->routeIs('approvals.inbox'));
            $items[] = $this->item('kalender', 'Kalender Cuti', route('team-calendar.index'), request()->routeIs('team-calendar.index'));
        }

        if ($this->showAdminPanel) {
            $items[] = $this->item('panel-admin', 'Panel Admin', '/admin', false, false);
        }

        $items[] = $this->item('akun', 'Akun', route('account.show'), request()->routeIs('account.show'));

        return $items;
    }

    public function render()
    {
        return view('livewire.portal-navigation');
    }

    /**
     * @return array{key: string, label: string, href: string, icon: string, active: bool, showInMobile: bool}
     */
    private function item(string $key, string $label, string $href, bool $active, bool $showInMobile = true): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'href' => $href,
            'icon' => $this->icon($key),
            'active' => $active,
            'showInMobile' => $showInMobile,
        ];
    }

    private function icon(string $key): string
    {
        return match ($key) {
            'beranda' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z',
            'ajukan' => 'M12 5v14M5 12h14',
            'riwayat' => 'M3 12a9 9 0 1 0 2.64-6.36M3 4v5h5',
            'persetujuan' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            'kalender' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
            'panel-admin' => 'M12 3l7 3v5.25c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3Z',
            default => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0',
        };
    }

    private function role(User $user): ?UserRole
    {
        $rawRole = $user->getAttribute('role');

        return $rawRole instanceof UserRole
            ? $rawRole
            : (is_string($rawRole) ? UserRole::tryFrom($rawRole) : null);
    }
}
