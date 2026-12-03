<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;

final class TeamCalendar extends Component
{
    public string $month = '';

    public function mount(): void
    {
        $this->month = request('month')
            ?? CarbonImmutable::today((string) config('app.display_timezone'))->format('Y-m');

        if (! preg_match('/^\d{4}-\d{2}$/', $this->month)) {
            $this->month = CarbonImmutable::today((string) config('app.display_timezone'))->format('Y-m');
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function entries(): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        $role = $user->getAttribute('role');
        $role = $role instanceof UserRole
            ? $role
            : (is_string($role) ? UserRole::tryFrom($role) : null);

        if ($role === null) {
            return [];
        }

        $start = CarbonImmutable::createFromFormat('!Y-m', $this->month);

        if (! $start instanceof CarbonImmutable) {
            return [];
        }

        $end = $start->endOfMonth();
        $requests = app(LeaveRequestContract::class)->teamCalendarBetween(
            (int) $user->getKey(),
            $role,
            $start,
            $end,
        );

        return array_map(static fn ($request): array => [
            'id' => $request->id,
            'employeeName' => $request->employeeName ?? 'Karyawan',
            'leaveTypeName' => $request->leaveTypeName ?? 'Pengajuan',
            'startDate' => $request->startDate->format('d M Y'),
            'endDate' => $request->endDate->format('d M Y'),
            'status' => $request->status->getLabel(),
        ], $requests);
    }

    public function changeMonth(string $month): void
    {
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $this->month = $month;
        }
    }

    public function render()
    {
        return view('livewire.team-calendar');
    }
}
